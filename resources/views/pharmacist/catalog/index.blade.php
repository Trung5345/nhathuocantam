@extends('layout')
@section('title', 'Tra cứu sản phẩm · An Tâm')
@section('content')
<a class="back-link" href="{{ route('pharmacist.dashboard') }}">Về bảng điều khiển</a>
<h1>Tra cứu thuốc và sản phẩm</h1>
<form class="row g-2 mb-4" method="get" action="{{ route('pharmacist.catalog.index') }}">
    <div class="col-md-6">
        <label class="form-label" for="drug-search">Tên, hoạt chất, số đăng ký hoặc mã SKU</label>
        <input type="search" class="form-control" name="q" id="drug-search" maxlength="100" value="{{ $term }}">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="type">Phân loại</label>
        <select class="form-select" id="type" name="type">
            <option value="">Tất cả</option>
            @foreach (\App\Enums\ProductType::cases() as $option)
                <option value="{{ $option->value }}" @selected($type === $option)>{{ $option->label() }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2 align-self-end"><button class="btn btn-shop" type="submit">Tra cứu</button></div>
</form>
<div class="table-responsive table-panel">
    <table class="table align-middle mb-0">
        <thead><tr><th>Sản phẩm</th><th>Số đăng ký</th><th>Hoạt chất</th><th>Nguồn</th></tr></thead>
        <tbody>
            @forelse ($products as $product)
                <tr>
                    <td>@include('catalog.table-product', ['productLink' => route('pharmacist.catalog.show', $product)])</td>
                    <td>{{ $product->registration_number ?? '—' }}</td>
                    <td>{{ $product->ingredients ?? 'Cần bổ sung' }}</td>
                    <td>@if ($product->source_url)<a href="{{ $product->source_url }}" target="_blank" rel="noopener noreferrer">Xem nguồn</a>@else Cần bổ sung @endif</td>
                </tr>
            @empty
                <tr><td colspan="4">Không tìm thấy sản phẩm phù hợp.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $products->links('pagination::bootstrap-5') }}</div>
@endsection
