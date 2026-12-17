<div class="catalog-price">
    @if ($foreignPrice = $product->foreignPriceReference())
        <div class="product-price">
            {{ number_format($foreignPrice['amount'], $foreignPrice['currency'] === 'JPY' ? 0 : 2, ',', '.') }} {{ $foreignPrice['currency'] }}
            <small>/ {{ $foreignPrice['tablets'] }} viên</small>
        </div>
        <small class="text-secondary">{{ $foreignPrice['basis'] }}</small>
    @elseif ($product->price_kind !== 'missing')
        <div class="product-price">{{ number_format($product->price, 0, ',', '.') }} ₫ <small>/ {{ $product->unit }}</small></div>
        @if ($product->compare_at_price > $product->price)<del class="old-price">{{ number_format($product->compare_at_price, 0, ',', '.') }} ₫</del>@endif
    @endif
    @if (! $foreignPrice && ($priceLabel = $product->priceLabel()))
        <small class="text-secondary">{{ $priceLabel }}</small>
    @endif
</div>
