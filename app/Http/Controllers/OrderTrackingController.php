<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Order;
use App\Services\Inventory;
use App\Services\WebNotifications;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderTrackingController extends Controller
{
    public function __construct(private WebNotifications $notifications) {}

    public function index(Request $request)
    {
        $status = OrderStatus::tryFrom($request->string('status')->toString());
        $term = trim($request->string('q')->limit(100, '')->toString());
        $sortOptions = ['priority' => 'Ưu tiên xử lý', 'newest' => 'Mới nhất', 'oldest' => 'Cũ nhất'];
        $sort = $request->string('sort')->toString();
        if (! isset($sortOptions[$sort])) {
            $sort = $request->routeIs('staff.*') ? 'priority' : 'newest';
        }

        $query = Order::withCount('items')->when($status, fn ($query) => $query->where('status', $status))
            ->when($term !== '', fn ($query) => $query->where(function ($matches) use ($term) {
                $matches->whereLike('recipient', '%'.$term.'%')->orWhereLike('phone', '%'.$term.'%');
                if (ctype_digit($term)) {
                    $matches->orWhere('id', (int) $term);
                }
            }));
        if ($sort === 'priority') {
            $active = OrderStatus::activeValues();
            $query->orderByRaw('CASE status WHEN ? THEN 0 WHEN ? THEN 1 WHEN ? THEN 2 WHEN ? THEN 3 ELSE 4 END', $active)
                ->orderByRaw('CASE WHEN status IN (?, ?, ?, ?) THEN created_at END ASC', $active);
        }
        $direction = $sort === 'oldest' ? 'asc' : 'desc';
        $orders = $query->orderBy('created_at', $direction)->orderBy('id', $direction)->paginate(12)->withQueryString();

        return view('staff.orders', compact('status', 'orders', 'term', 'sort', 'sortOptions'));
    }

    public function show(Order $order)
    {
        Gate::authorize('view', $order);
        $order->load(['items.product.photos', 'returnRequest', 'statusUpdates' => fn ($query) => $query->orderBy('id')]);

        return view('cart.order', compact('order'));
    }

    public function success(Order $order)
    {
        Gate::authorize('view', $order);

        return view('cart.success', compact('order'));
    }

    public function cancel(Request $request, Order $order, Inventory $inventory)
    {
        Gate::authorize('cancel', $order);
        $data = $request->validate(['note' => ['required', 'string', 'max:300']]);

        DB::transaction(function () use ($order, $inventory, $request, $data) {
            $current = Order::lockForUpdate()->findOrFail($order->id);
            if ($current->status !== OrderStatus::Pending) {
                throw ValidationException::withMessages(['status' => 'Chỉ có thể hủy đơn đang chờ xác nhận.']);
            }

            $this->recordStatus($current, OrderStatus::Cancelled, $request->user()->id, $data['note'], $inventory);
        }, 3);

        return redirect()->route('orders.show', $order)->with('success', 'Đã hủy đơn hàng.');
    }

    public function update(Request $request, Order $order, Inventory $inventory)
    {
        Gate::authorize('process', $order);
        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'note' => ['nullable', 'string', 'max:300', 'required_if:status,cancelled,delivery_failed,returned_warehouse'],
        ]);
        $next = OrderStatus::from($data['status']);

        DB::transaction(function () use ($order, $inventory, $request, $data, $next) {
            $current = Order::lockForUpdate()->findOrFail($order->id);
            if (! in_array($next, $current->status->next(), true)) {
                throw ValidationException::withMessages(['status' => 'Đơn hàng không thể chuyển sang trạng thái đã chọn.']);
            }
            $this->recordStatus($current, $next, $request->user()->id, $data['note'] ?? null, $inventory);
        }, 3);

        return back()->with('success', 'Đã cập nhật trạng thái đơn hàng.');
    }

    private function recordStatus(Order $order, OrderStatus $next, int $actor, ?string $note, Inventory $inventory): void
    {
        if (in_array($next, [OrderStatus::Cancelled, OrderStatus::ReturnedWarehouse], true)) {
            $inventory->restore($order, $actor);
        }
        if ($next === OrderStatus::Shipping) {
            $inventory->verifyShipment($order);
        }

        $order->status = $next;
        $order->save();
        $order->statusUpdates()->create(['status' => $next, 'user_id' => $actor, 'note' => $note]);

        if ($actor === $order->user_id) {
            foreach ([Role::Staff, Role::Admin] as $role) {
                $this->notifications->send($this->notifications->forRole($role), 'Khách đã hủy đơn',
                    'Đơn #'.$order->id.' đã được hủy và hoàn tồn.', route($role->value.'.orders.show', $order, false));
            }
        } else {
            $this->notifications->send($this->notifications->forRole(Role::User, $order->user_id), 'Cập nhật đơn hàng',
                'Đơn #'.$order->id.' · '.$next->label(), route('orders.show', $order, false));
        }
    }
}
