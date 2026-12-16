<div class="catalog-price">
    @if ($product->price_kind !== 'missing')
        <div class="product-price">{{ number_format($product->price, 0, ',', '.') }} ₫ <small>/ {{ $product->unit }}</small></div>
        @if ($product->compare_at_price > $product->price)<del class="old-price">{{ number_format($product->compare_at_price, 0, ',', '.') }} ₫</del>@endif
    @endif
    @if ($priceLabel = $product->priceLabel())
        <small class="text-secondary">{{ $priceLabel }}</small>
    @endif
</div>
