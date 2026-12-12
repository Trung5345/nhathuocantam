@php($cardPhotoUrls = $product->photoUrls())
<article class="product-card">
    <div class="product-media">
        <a href="{{ route('products.show', $product) }}" class="d-block h-100">
            @include('catalog.image', ['imageUrls' => $cardPhotoUrls])
            @if ($cardPhotoUrls === [] && ! $product->packaging_reference_url)
                <span class="product-image-note">Chưa có ảnh bao bì</span>
            @endif
            @if ($product->price > 0 && $product->compare_at_price > $product->price)
                <span class="discount-chip">−{{ round(100 * (1 - $product->price / $product->compare_at_price)) }}%</span>
            @endif
        </a>
        @include('catalog.packaging-reference', ['hasPhoto' => $cardPhotoUrls !== []])
    </div>
    <div class="product-copy">
        <small>{{ $product->brand?->name ?? $product->product_type->label() }}</small>
        <h3><a href="{{ route('products.show', $product) }}">{{ $product->name }}</a></h3>
        @include('catalog.price')
        @include('catalog.add')
    </div>
</article>
