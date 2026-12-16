@php
    $cardPhotoUrls = $product->photoUrls();
    [$guidePurpose, $guidePhoto] = $guidePreview ?? [null, null];
    $showDrugInfo = ! $guidePurpose && in_array($product->product_type, [\App\Enums\ProductType::OTC, \App\Enums\ProductType::Prescription], true);
@endphp
<article class="product-card">
    <div class="product-media">
        <a href="{{ route('products.show', $product) }}" class="d-block h-100">
            @if ($cardPhotoUrls === [] && $guidePhoto)
                <img src="{{ asset($guidePhoto) }}" alt="{{ $product->name }}" width="600" height="600" loading="lazy">
            @else
                @include('catalog.image', ['imageUrls' => $cardPhotoUrls])
            @endif
            @if ($cardPhotoUrls === [] && ! $guidePhoto && ! $product->packaging_reference_url)
                <span class="product-image-note">Chưa có ảnh sản phẩm</span>
            @endif
            @if ($product->price > 0 && $product->compare_at_price > $product->price)
                <span class="discount-chip">−{{ round(100 * (1 - $product->price / $product->compare_at_price)) }}%</span>
            @endif
        </a>
        @include('catalog.packaging-reference', ['hasPhoto' => $cardPhotoUrls !== [] || $guidePhoto !== null])
    </div>
    <div class="product-copy">
        <div class="product-card-info">
            <small>{{ $guidePurpose ?? $product->brand?->name ?? $product->product_type->label() }}</small>
            <h3><a href="{{ route('products.show', $product) }}">{{ $product->name }}</a></h3>
            @if ($showDrugInfo)
                @if ($product->ingredients)
                    <p class="product-drug-ingredients"><span>Hoạt chất</span> {{ $product->ingredients }}</p>
                @endif
                @if ($product->dosage_form)
                    <small>{{ $product->dosage_form }}</small>
                @endif
                <a class="catalog-info-jump product-drug-info-link" href="{{ route('products.show', $product) }}#catalog-details-title">Xem thông tin thuốc</a>
            @endif
        </div>
        @include('catalog.price')
        <div class="product-card-actions">
            @include('catalog.add')
            @if ($guidePurpose && (! $product->canBuyOnline() || $product->sellableStock() <= 0))
                <a class="btn btn-outline-shop product-action" href="{{ route('products.show', $product) }}">Xem sản phẩm</a>
            @endif
        </div>
    </div>
</article>
