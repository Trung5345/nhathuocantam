<li class="order-item">
    <img class="order-item-photo" src="{{ $product?->imageUrl() ?? asset('images/catalog-general.webp') }}" alt="" loading="lazy" width="56" height="56">
    <div class="order-item-name">
        @if ($product)
            <a href="{{ route('products.show', $product) }}">{{ $name }}</a>
        @else
            {{ $name }}
        @endif
        <small class="d-block text-secondary">Số lượng {{ $quantity }}{{ isset($unit) ? ' '.$unit : '' }}</small>
    </div>
    <strong class="order-item-price">{{ number_format($price * $quantity, 0, ',', '.') }} đ</strong>
</li>
