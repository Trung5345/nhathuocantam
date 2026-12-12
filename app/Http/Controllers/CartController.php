<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promotion;
use App\Services\Inventory;
use App\Services\ShippingDivisions;
use App\Services\WebNotifications;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    private const PROMOTION_RULES = ['nullable', 'alpha_dash:ascii', 'max:32'];

    public function __construct(private WebNotifications $notifications) {}

    public function index(Request $request)
    {
        return view('cart.index', $this->summary($request));
    }

    public function add(Request $request, Product $product)
    {
        $data = $request->validate([
            'quantity' => ['sometimes', 'required', 'integer', 'between:1,99'],
            'sale_unit' => ['sometimes', 'required', 'string', 'max:30'],
        ]);
        $units = $product->unitsForSale();
        $unit = $data['sale_unit'] ?? $product->unit;
        if (! isset($units[$unit])) {
            throw ValidationException::withMessages(['quantity' => 'Đơn vị bán không hợp lệ.']);
        }
        $cart = $request->session()->get('cart', []);
        if (! isset($cart[$product->id]) && count($cart) >= 50) {
            throw ValidationException::withMessages(['quantity' => 'Giỏ hàng chứa tối đa 50 sản phẩm khác nhau.']);
        }

        return $this->setQuantity($request, $product, ($cart[$product->id] ?? 0) + $units[$unit] * ($data['quantity'] ?? 1));
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'between:1,99']]);
        abort_unless($request->session()->has('cart.'.$product->id), 404);

        return $this->setQuantity($request, $product, (int) $data['quantity']);
    }

    public function remove(Request $request, int $id)
    {
        $request->session()->forget('cart.'.$id);

        return back()->with('success', 'Đã bỏ sản phẩm khỏi giỏ.');
    }

    public function checkout(Request $request, ShippingDivisions $divisions)
    {
        $summary = $this->summary($request);
        if ($summary['cart'] === [] || ! $summary['available']) {
            return redirect()->route('cart.index');
        }

        $province = $request->old('province_code');
        $promotionCode = $request->session()->get('checkout_promotion', '');
        $promotion = $promotionCode !== '' ? Promotion::active()->where('code', $promotionCode)->first() : null;
        if (! $promotion) {
            $request->session()->forget('checkout_promotion');
        }

        return view('cart.checkout', $summary + [
            'provinces' => $divisions->provinces(),
            'wards' => $divisions->wards(is_string($province) ? $province : null),
            'promotion' => $promotion,
            'discount' => $promotion?->discountFor($summary['total']) ?? 0,
        ]);
    }

    public function previewPromotion(Request $request)
    {
        $summary = $this->summary($request);
        if ($summary['cart'] === [] || ! $summary['available']) {
            return redirect()->route('cart.index');
        }

        $fields = array_filter($request->only([
            'recipient', 'phone', 'province_code', 'ward_code', 'address', 'promotion_code',
        ]), fn ($value) => is_string($value) || $value === null);
        $redirect = redirect()->route('checkout')->withInput($fields);
        $validator = Validator::make($request->only('promotion_code'), ['promotion_code' => self::PROMOTION_RULES]);
        if ($validator->fails()) {
            return $redirect->withErrors($validator);
        }

        $code = Promotion::normalizeCode($validator->validated()['promotion_code'] ?? '');
        if ($code !== '' && ! Promotion::active()->where('code', $code)->exists()) {
            return $redirect->withErrors(['promotion_code' => 'Mã khuyến mãi không tồn tại hoặc không còn hiệu lực.']);
        }

        if ($code === '') {
            $request->session()->forget('checkout_promotion');
        } else {
            $request->session()->put('checkout_promotion', $code);
        }

        return $redirect;
    }

    public function place(Request $request, Inventory $inventory, ShippingDivisions $divisions)
    {
        $byCode = $request->hasAny(['province_code', 'ward_code']);
        $province = $request->input('province_code');
        $wards = $byCode && is_string($province) ? $divisions->wards($province) : [];
        $locationRules = $byCode ? [
            'province_code' => ['required', 'string', 'size:2', Rule::in(array_keys($divisions->provinces()))],
            'ward_code' => ['required', 'string', 'size:5', Rule::in(array_keys($wards))],
        ] : ['province' => ['required', 'string', 'max:100']];

        $data = $request->validate([
            'recipient' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^0[0-9]{9}$/'],
            'address' => ['required', 'string', 'max:250'],
            'promotion_code' => self::PROMOTION_RULES,
            'quoted_total' => ['sometimes', 'required', 'integer', 'min:0'],
            'payment_method' => ['sometimes', 'required', 'in:cod'],
        ] + $locationRules, [
            'province_code.required' => 'Vui lòng chọn tỉnh hoặc thành phố.',
            'province_code.in' => 'Tỉnh hoặc thành phố đã chọn không hợp lệ.',
            'ward_code.required' => 'Vui lòng chọn phường, xã hoặc đặc khu.',
            'ward_code.in' => 'Địa phương đã chọn không thuộc tỉnh hoặc thành phố này.',
        ]);
        if ($byCode) {
            $data['province'] = $divisions->provinces()[$data['province_code']];
            $data['ward'] = $wards[$data['ward_code']];
            unset($data['province_code'], $data['ward_code']);
        }
        $code = Promotion::normalizeCode($data['promotion_code'] ?? '');
        $quotedTotal = isset($data['quoted_total']) ? (int) $data['quoted_total'] : null;
        unset($data['promotion_code'], $data['quoted_total']);
        if ($quotedTotal !== null && $code !== $request->session()->get('checkout_promotion', '')) {
            throw ValidationException::withMessages(['promotion_code' => 'Bấm Áp dụng để cập nhật mã trước khi đặt hàng.']);
        }

        $cart = $request->session()->get('cart', []);
        if ($cart === []) {
            return redirect()->route('cart.index');
        }

        $order = DB::transaction(function () use ($cart, $data, $request, $inventory, $code, $quotedTotal) {
            $products = Product::whereKey(array_keys($cart))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $items = [];
            $total = 0;

            foreach ($cart as $id => $quantity) {
                $product = $products->get($id);
                if (! $product) {
                    throw ValidationException::withMessages([
                        'cart' => 'Một sản phẩm đã bị xóa. Hãy cập nhật giỏ hàng.',
                    ]);
                }
                if (! $product->canBuyOnline()) {
                    throw ValidationException::withMessages(['cart' => $product->name.' · '.$product->purchaseRestriction().'.']);
                }

                $items[] = ['product_id' => $id, 'product_name' => $product->name, 'price' => $product->price, 'quantity' => $quantity];
                $total += $product->price * $quantity;
            }

            $promotion = $code === '' ? null : Promotion::active()->where('code', $code)->lockForUpdate()->first();
            if ($code !== '' && ! $promotion) {
                throw ValidationException::withMessages(['promotion_code' => 'Mã khuyến mãi không tồn tại hoặc không còn hiệu lực.']);
            }
            $discount = $promotion?->discountFor($total) ?? 0;
            if ($quotedTotal !== null && $quotedTotal !== $total - $discount) {
                throw ValidationException::withMessages(['cart' => 'Số tiền cần trả đã thay đổi. Vui lòng kiểm tra lại trước khi đặt hàng.']);
            }
            $order = Order::create($data + [
                'user_id' => $request->user()->id,
                'total' => $total - $discount,
                'discount_amount' => $discount,
                'promotion_code' => $promotion?->code,
            ]);
            foreach ($cart as $id => $quantity) {
                $inventory->allocate($products->get($id), $quantity, $order);
            }
            $order->items()->createMany($items);
            $order->statusUpdates()->create(['status' => $order->status, 'user_id' => $order->user_id]);
            $this->notifications->send([$order->user_id], 'Đặt hàng thành công',
                'Đơn #'.$order->id.' đang chờ xác nhận.', route('orders.show', $order, false));
            foreach ([Role::Staff, Role::Admin] as $role) {
                $this->notifications->send($this->notifications->forRole($role), 'Đơn hàng mới',
                    'Đơn #'.$order->id.' đang chờ xử lý.', route($role->value.'.orders.show', $order, false));
            }

            return $order;
        }, 3);

        $request->session()->forget(['cart', 'checkout_promotion']);

        if (isset($data['payment_method'])) {
            return redirect()->route('orders.success', $order);
        }

        return redirect()->route('orders.index')->with('success', 'Đã đặt đơn hàng mô phỏng #'.$order->id.'.');
    }

    public function orders(Request $request)
    {
        $orders = Order::with('items')->where('user_id', $request->user()->id)->latest('id')->paginate(8);

        return view('cart.orders', compact('orders'));
    }

    public function provinces()
    {
        try {
            $provinces = Cache::remember('provinces-v2', now()->addDay(), function () {
                $data = Http::connectTimeout(2)->timeout(4)->acceptJson()
                    ->get('https://provinces.open-api.vn/api/v2/p/')->throw()->json();

                if (! is_array($data) || ! array_is_list($data) || $data === []) {
                    throw new \UnexpectedValueException('Danh sách tỉnh, thành không hợp lệ.');
                }

                return collect($data)->pluck('name')->filter(fn ($name) => is_string($name) && $name !== '')->values()->all();
            });

            return response()->json($provinces);
        } catch (HttpClientException|\UnexpectedValueException $exception) {
            return response()->json(['message' => 'Bạn có thể nhập tỉnh, thành phố trực tiếp.'], 503);
        }
    }

    public function wards(string $province, ShippingDivisions $divisions)
    {
        $wards = $divisions->wards($province);
        abort_if($wards === [], 404);

        return response()->json(collect($wards)->map(fn ($name, $code) => [
            'code' => (string) $code,
            'name' => $name,
        ])->values());
    }

    private function setQuantity(Request $request, Product $product, int $quantity)
    {
        if (! $product->canBuyOnline()) {
            throw ValidationException::withMessages(['quantity' => $product->purchaseRestriction().'.']);
        }
        $product->loadSellableStock();
        if ($quantity > 99 || $quantity > $product->sellableStock()) {
            throw ValidationException::withMessages(['quantity' => 'Sản phẩm không còn đủ số lượng yêu cầu.']);
        }
        $request->session()->put('cart.'.$product->id, $quantity);

        return $request->expectsJson()
            ? response()->json(['count' => array_sum($request->session()->get('cart', [])), 'message' => 'Đã thêm vào giỏ hàng.'])
            : back()->with('success', 'Đã cập nhật giỏ hàng.');
    }

    private function summary(Request $request): array
    {
        $cart = $request->session()->get('cart', []);
        $products = Product::with('photos')->withSellableStock()->whereKey(array_keys($cart))->get()->keyBy('id');
        $total = 0;
        $available = true;
        foreach ($cart as $id => $quantity) {
            $product = $products->get($id);
            if (! $product || ! $product->canBuyOnline() || $product->sellableStock() < $quantity) {
                $available = false;
            }
            $total += ($product?->canBuyOnline() ? $product->price : 0) * $quantity;
        }

        return compact('cart', 'products', 'total', 'available');
    }
}
