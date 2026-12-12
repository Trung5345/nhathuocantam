<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\StockMovement;
use App\Services\Inventory;
use App\Services\WebNotifications;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class OrderReturnController extends Controller
{
    public function __construct(private WebNotifications $notifications) {}

    public function index(Request $request)
    {
        $status = $request->string('status')->toString();
        $returns = OrderReturn::with(['order.items', 'order.saleMovements' => fn ($query) => $query
            ->with('batch')->whereHas('batch', fn ($batches) => $batches->where('expires_on', '>=', Inventory::today()))])
            ->when(isset(OrderReturn::STATUS_LABELS[$status]), fn ($query) => $query->where('status', $status))
            ->latest('id')->paginate(12)->withQueryString();

        return view('staff.returns', compact('returns', 'status'));
    }

    public function store(Request $request, Order $order)
    {
        Gate::authorize('view', $order);
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1500'],
            'quantities' => ['required', 'array'],
            'quantities.*' => ['required', 'integer', 'min:0'],
        ]);
        DB::transaction(function () use ($order, $data) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);
            if ($locked->status !== OrderStatus::Completed || $locked->returnRequest()->exists()) {
                throw ValidationException::withMessages(['reason' => 'Đơn chưa hoàn tất hoặc đã có yêu cầu đổi trả.']);
            }
            $return = $locked->returnRequest()->make(['reason' => $data['reason']]);
            $return->requested_items = $this->validateQuantities($data['quantities'],
                $locked->items()->pluck('quantity', 'id')->all(), 'quantities');
            $return->save();
            $this->notifications->send($this->notifications->forRole(Role::Staff), 'Yêu cầu đổi trả mới',
                'Đơn #'.$locked->id.' có yêu cầu đổi trả đang chờ xử lý.', route('staff.returns.index', ['status' => 'pending'], false));
        }, 3);

        return back()->with('success', 'Đã gửi yêu cầu đổi trả.');
    }

    public function update(Request $request, OrderReturn $orderReturn, Inventory $inventory)
    {
        Gate::authorize('process', $orderReturn->order);
        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected,received,refunded'],
            'resolution' => ['required_if:status,approved,rejected', 'nullable', 'string', 'max:1500'],
            'receipt_note' => ['required_if:status,received', 'nullable', 'string', 'max:1500'],
            'restock' => ['sometimes', 'boolean'],
            'received_items' => ['sometimes', 'array'],
            'received_items.*' => ['required', 'integer', 'min:0'],
            'restock_items' => ['sometimes', 'array'],
            'restock_items.*' => ['required', 'integer', 'min:0'],
            'refund_amount' => ['required_if:status,refunded', 'nullable', 'integer', 'min:0'],
            'refund_note' => ['required_if:status,refunded', 'nullable', 'string', 'max:1500'],
        ]);

        DB::transaction(function () use ($orderReturn, $data, $request, $inventory) {
            $order = Order::lockForUpdate()->findOrFail($orderReturn->order_id);
            $return = OrderReturn::lockForUpdate()->findOrFail($orderReturn->id);
            $return->setRelation('order', $order);
            $allowed = match ($return->status) {
                'pending' => ['approved', 'rejected'],
                'approved' => ['received'],
                'received' => ['refunded'],
                default => [],
            };
            $next = $data['status'];
            if (! in_array($next, $allowed, true)) {
                throw ValidationException::withMessages(['status' => 'Yêu cầu đã đổi trạng thái hoặc không thể thực hiện thao tác này.']);
            }

            $actor = $request->user()->id;
            $details = match ($next) {
                'received' => $return->requested_items === null
                    ? $this->receiveLegacy($order, $inventory, $actor, $data)
                    : $this->receiveItems($return, $inventory, $actor, $data),
                'refunded' => $this->refund($return, $actor, $data),
                default => ['resolution' => $data['resolution'], 'handled_by' => $actor],
            };
            $return->forceFill($details + ['status' => $next])->save();
            $this->notifications->send($this->notifications->forRole(Role::User, $order->user_id), 'Cập nhật đổi trả',
                'Đơn #'.$order->id.' · '.$return->statusLabel(), route('orders.show', $order, false));
        }, 3);

        return back()->with('success', 'Đã cập nhật yêu cầu đổi trả.');
    }

    private function receiveLegacy(Order $order, Inventory $inventory, int $actor, array $data): array
    {
        $restock = $data['restock'] ?? false;
        if ($restock) {
            $sold = -StockMovement::where('order_id', $order->id)->where('kind', 'sale')->sum('quantity');
            if ($sold < 1 || $sold !== (int) $order->items()->sum('quantity')) {
                throw ValidationException::withMessages(['restock' => 'Đơn này thiếu lịch sử xuất kho để nhập lại tự động.']);
            }
            $inventory->restore($order, $actor);
        }

        return [
            'receipt_note' => $data['receipt_note'], 'received_at' => now(), 'received_by' => $actor,
            'restocked_at' => $restock ? now() : null,
        ];
    }

    private function receiveItems(OrderReturn $return, Inventory $inventory, int $actor, array $data): array
    {
        $received = $this->validateQuantities($data['received_items'] ?? [], $return->requested_items, 'received_items');
        $byProduct = [];
        foreach ($return->order->items as $item) {
            $byProduct[$item->product_id] = ($byProduct[$item->product_id] ?? 0) + ($received[$item->id] ?? 0);
        }
        $restock = array_filter(array_map('intval', $data['restock_items'] ?? []));
        if ($restock) {
            $inventory->restoreSelected($return->order, $actor, $restock, $byProduct);
        }

        return [
            'received_items' => $received,
            'receipt_note' => $data['receipt_note'], 'received_at' => now(), 'received_by' => $actor,
            'restocked_at' => $restock ? now() : null,
        ];
    }

    private function validateQuantities(array $values, array $limits, string $field): array
    {
        foreach ($values as $item => $quantity) {
            if (! isset($limits[$item]) || (int) $quantity > $limits[$item]) {
                throw ValidationException::withMessages([$field => 'Sản phẩm hoặc số lượng vượt phạm vi đổi trả.']);
            }
        }
        $selected = array_filter(array_map('intval', $values));
        if (! $selected) {
            throw ValidationException::withMessages([$field => 'Hãy chọn số lượng lớn hơn 0 cho ít nhất một sản phẩm.']);
        }

        return $selected;
    }

    private function refund(OrderReturn $return, int $actor, array $data): array
    {
        $limit = $return->refundLimit();
        if ($data['refund_amount'] > $limit || ($limit > 0 && (int) $data['refund_amount'] < 1)) {
            throw ValidationException::withMessages(['refund_amount' => 'Nhập số tiền trong giới hạn hoàn của hàng đã nhận.']);
        }

        return [
            'refund_amount' => $data['refund_amount'], 'refund_note' => $data['refund_note'],
            'refunded_at' => now(), 'refunded_by' => $actor,
        ];
    }
}
