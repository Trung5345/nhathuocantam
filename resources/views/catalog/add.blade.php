@if ($product->product_type === \App\Enums\ProductType::Prescription)
    @if (! auth()->check() || auth()->user()->role === 'user')
        <a class="btn btn-outline-shop product-action" href="{{ route('consultations.create') }}"><i class="bi bi-chat-dots"></i> Tư vấn dược sĩ</a>
    @elseif (auth()->user()->role === 'pharmacist')
        <a class="btn btn-outline-shop product-action" href="{{ route('pharmacist.catalog.show', $product) }}">Tra cứu thuốc</a>
    @else
        <span class="product-restriction">Thuốc kê đơn</span>
    @endif
@elseif ($product->sellableStock() <= 0 && $product->product_type !== \App\Enums\ProductType::Unverified)
    <span class="product-restriction">Hết hàng</span>
@elseif (! $product->canBuyOnline())
    <span class="product-restriction">{{ $product->purchaseRestriction() }}</span>
@elseif (! auth()->check() || auth()->user()->role === 'user')
    <form data-add-cart action="{{ route('cart.add', $product) }}" method="post" class="buy-form">
        @csrf
        @if ($buyDetail ?? false)
            <div class="buy-options">
                <div><label class="form-label" for="sale-unit">Đơn vị bán</label><select class="form-select" id="sale-unit" name="sale_unit">@foreach ($product->unitsForSale() as $unit => $factor)<option value="{{ $unit }}" @disabled($factor > $product->sellableStock())>{{ $unit }}{{ $factor > 1 ? ' ('.$factor.' '.$product->unit.')' : '' }}</option>@endforeach</select></div>
                <div><label class="form-label" for="buy-quantity">Số lượng</label><input class="form-control" id="buy-quantity" name="quantity" type="number" min="1" max="{{ min(99, $product->sellableStock()) }}" value="1" required></div>
            </div>
        @endif
        <button class="btn btn-shop product-action" type="submit"><i class="bi bi-bag-plus"></i> Chọn mua</button>
    </form>
@endif
