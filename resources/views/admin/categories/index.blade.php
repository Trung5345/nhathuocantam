@extends('layout')
@section('title', 'Quản lý danh mục · An Tâm')

@section('content')
<div class="section-heading">
    <h1>Quản lý danh mục</h1>
    <a class="btn btn-shop" href="{{ route('admin.categories.create') }}">Thêm danh mục</a>
</div>
<form class="admin-search"><input class="form-control" type="search" name="q" value="{{ $term }}" placeholder="Tìm danh mục" aria-label="Tìm danh mục">
    <select name="level" class="form-select" aria-label="Cấp danh mục"><option value="">Tất cả cấp</option><option value="root" @selected($level === 'root')>Danh mục gốc</option><option value="child" @selected($level === 'child')>Danh mục con</option></select>
    <button class="btn btn-outline-shop">Lọc</button>
</form>
<div class="table-responsive table-panel">
    <table class="table align-middle mb-0">
        <thead><tr><th>Danh mục</th><th>Mô tả</th><th>Sản phẩm</th><th>Thao tác</th></tr></thead>
        <tbody>
        @forelse ($categories as $category)
            <tr>
                <td><a href="{{ route('products.index', ['category' => $category->id]) }}">{{ $category->name }}</a>@if ($category->parent)<small class="d-block text-secondary">{{ $category->parent->name }}</small>@endif</td>
                <td>{{ $category->description }}</td><td>{{ $category->products_count }}</td>
                <td><div class="table-actions">
                    <a class="btn btn-sm btn-outline-shop" href="{{ route('admin.categories.edit', $category) }}">Sửa</a>
                    <form method="post" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="Xóa danh mục này?">
                        @csrf @method('DELETE') <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                    </form>
                </div></td>
            </tr>
        @empty
            <tr><td colspan="4">Chưa có danh mục.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $categories->links('pagination::bootstrap-5') }}</div>
@endsection
