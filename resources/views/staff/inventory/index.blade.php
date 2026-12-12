@extends('layout')
@section('title', 'Quản lý kho · An Tâm')
@section('content')
@php($ops = request()->routeIs('admin.*') ? 'admin' : 'staff')

<h1 class="mb-3">Quản lý kho</h1>
<form class="admin-search" action="{{ route($ops.'.inventory.index') }}">
    <label class="visually-hidden" for="stock-search">Tìm theo tên hoặc mã</label>
    <input class="form-control" type="search" id="stock-search" name="q" value="{{ $term }}" maxlength="100" placeholder="Tìm theo tên hoặc mã">
    <select class="form-select" name="stock" aria-label="Lọc tồn kho">
        @foreach (['' => 'Tất cả tồn kho','low' => 'Tồn kho thấp','empty' => 'Hết hàng','soon' => 'Lô sắp hết hạn','expired' => 'Lô hết hạn'] as $value=>$label)
        <option value="{{ $value }}" @selected($stockFilter === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <button class="btn btn-outline-shop" type="submit">Tìm</button>
</form>
<div class="table-responsive table-panel">
    <table class="table align-middle mb-0">
        <thead><tr><th>Sản phẩm</th><th>Mã</th><th>Tổng tồn</th><th>Tồn còn hạn</th><th>Hết hạn</th></tr></thead>
        <tbody>
        @forelse ($products as $product)
            <tr>
                <td>@include('catalog.table-product', ['productLink' => route($ops.'.inventory.show', $product)])</td>
                <td>{{ $product->sku }}</td><td>{{ $product->stock }}</td><td>{{ $product->sellableStock() }}</td><td>{{ $product->stock - $product->sellableStock() }}</td>
            </tr>
        @empty
            <tr><td colspan="5">Không tìm thấy sản phẩm.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $products->links('pagination::bootstrap-5') }}</div>
@endsection
