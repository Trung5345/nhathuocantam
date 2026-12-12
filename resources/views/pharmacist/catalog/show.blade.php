@extends('layout')
@section('title', $product->name.' · Tra cứu')
@section('content')
<a class="back-link" href="{{ route('pharmacist.catalog.index') }}">Về trang tra cứu</a>
<article class="order-panel">
    <div class="d-flex flex-wrap gap-3 align-items-center">
        <div class="catalog-detail-thumb">@include('catalog.image', ['eager' => true])</div>
        <div>
            <h1 class="h3 text-break">{{ $product->name }}</h1>
            <p class="mb-0">{{ $product->product_type->label() }} · {{ $product->sku }}</p>
        </div>
    </div>
</article>
@include('catalog.source-details', ['showSources' => true])
@endsection
