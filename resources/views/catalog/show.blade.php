@extends('layout')
@section('title', $product->name.' · An Tâm')
@section('content')
@php($photoUrls = $product->photoUrls())
<nav class="store-breadcrumb" aria-label="Đường dẫn">
    <a href="{{ route('home') }}">Trang chủ</a>
    @if ($product->category->parent)<a href="{{ route('products.index', ['category' => $product->category->parent_id]) }}">{{ $product->category->parent->name }}</a>@endif
    <a href="{{ route('products.index', ['category' => $product->category_id]) }}">{{ $product->category->name }}</a>
    <span>{{ $product->name }}</span>
</nav>
<article class="detail-panel row g-4">
    <div class="col-md-5">
        <div class="product-media detail-media">
            <img data-gallery-main src="{{ $photoUrls[0] ?? $product->photoPlaceholderUrl() }}" alt="{{ $photoUrls ? $product->name : 'Chưa có ảnh sản phẩm của '.$product->name }}" width="640" height="640">
            @if ($photoUrls === [] && ! $product->packaging_reference_url)<span class="product-image-note">Chưa có ảnh sản phẩm</span>@endif
            @include('catalog.packaging-reference', ['hasPhoto' => $photoUrls !== []])
        </div>
        @if (count($photoUrls) > 1)
            <div class="gallery-thumbs" aria-label="Bộ ảnh sản phẩm">
                @foreach ($photoUrls as $image)
                    <button type="button" class="btn" data-gallery-thumb="{{ $image }}" aria-label="Hiển thị ảnh {{ $loop->iteration }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"><img src="{{ $image }}" alt="" width="60" height="60"></button>
                @endforeach
            </div>
        @endif
    </div>
    <div class="col-md-7 detail-copy">
        <div class="product-meta"><span>{{ $product->product_type->label() }}</span><span>{{ $product->brand?->name ?? $product->sku }}</span></div>
        <h1>{{ $product->name }}</h1>
        <p class="text-secondary">{{ $product->packaging ?? ('Đơn vị: '.$product->unit) }} @if ($product->canBuyOnline()) · {{ $product->sellableStock() > 0 ? 'Còn hàng' : 'Hết hàng' }} @endif</p>
        @include('catalog.price')
        <div class="mt-4">@include('catalog.add', ['buyDetail' => true])</div>
        <a class="catalog-info-jump mt-3 d-inline-block" href="#catalog-details-title">Xem thông tin sản phẩm <i class="bi bi-arrow-down" aria-hidden="true"></i></a>
    </div>
</article>
@include('catalog.source-details')
@if ($related->isNotEmpty())
<section class="store-section"><div class="section-heading"><h2>Sản phẩm liên quan</h2></div>
    <div class="product-grid">@foreach ($related as $product) @include('catalog.card') @endforeach</div>
</section>
@endif
@endsection
