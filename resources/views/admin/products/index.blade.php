@extends('layout')
@section('title', 'Quản lý sản phẩm · An Tâm')

@section('content')
<div class="section-heading">
    <h1>Quản lý sản phẩm</h1>
    <a class="btn btn-shop" href="{{ route('admin.products.create') }}">Thêm sản phẩm</a>
</div>
<form action="{{ route('admin.products.index') }}" class="admin-search" role="search">
    <label class="visually-hidden" for="admin-search">Tìm sản phẩm</label>
    <input class="form-control" id="admin-search" type="search" name="q" value="{{ $term }}" maxlength="100" placeholder="Tìm theo tên hoặc mã">
    <select class="form-select" name="type" aria-label="Lọc phân loại"><option value="">Tất cả</option>
        @foreach (\App\Enums\ProductType::cases() as $option)<option value="{{ $option->value }}" @selected($type === $option)>{{ $option->label() }}</option>@endforeach
    </select>
    <button class="btn btn-outline-shop" type="submit">Tìm</button>
</form>
<div class="table-responsive table-panel">
    <table class="table align-middle mb-0">
        <thead><tr><th>Sản phẩm</th><th>Mã</th><th>Danh mục</th><th>Giá</th><th>Tồn kho</th><th>Thao tác</th></tr></thead>
        <tbody>
        @forelse ($products as $product)
            <tr>
                <td>@include('catalog.table-product', ['productLink' => route('products.show', $product)])</td>
                <td>{{ $product->sku }}</td><td>{{ $product->category->name }}</td>
                <td class="text-nowrap">@include('catalog.price')</td><td>{{ $product->stock }}</td>
                <td><div class="table-actions">
                    <a class="btn btn-sm btn-outline-shop" href="{{ route('admin.products.edit', $product) }}">Sửa</a>
                    <form method="post" action="{{ route('admin.products.destroy', $product) }}" data-confirm="Xóa sản phẩm này?">
                        @csrf @method('DELETE') <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                    </form>
                </div></td>
            </tr>
        @empty
            <tr><td colspan="6">Không tìm thấy sản phẩm.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $products->links('pagination::bootstrap-5') }}</div>
@endsection
