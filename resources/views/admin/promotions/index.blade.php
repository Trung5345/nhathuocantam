@extends('layout')
@section('title', 'Quản lý khuyến mãi · An Tâm')
@section('content')
<div class="section-heading"><h1>Quản lý khuyến mãi</h1><a class="btn btn-shop" href="{{ route('admin.promotions.create') }}">Thêm khuyến mãi</a></div>
<form class="admin-search"><input class="form-control" type="search" name="q" value="{{ $term }}" placeholder="Tên hoặc mã" aria-label="Tìm chương trình"><select class="form-select" name="state" aria-label="Lọc trạng thái"><option value="">Tất cả</option><option value="active" @selected($state==='active')>Đang áp dụng</option><option value="disabled" @selected($state==='disabled')>Đã tắt</option></select><button class="btn btn-outline-shop">Lọc</button></form>
<div class="table-responsive table-panel">
    <table class="table align-middle mb-0">
        <thead><tr><th>Mã</th><th>Tên</th><th>Giảm</th><th>Thời gian</th><th>Kích hoạt</th><th>Thao tác</th></tr></thead>
        <tbody>
        @forelse ($promotions as $promotion)
            <tr>
                <td>{{ $promotion->code }}</td><td>{{ $promotion->name }}</td><td>{{ $promotion->discount_percent }}%</td>
                <td class="text-nowrap">{{ $promotion->starts_on->format('d/m/Y') }} đến {{ $promotion->ends_on->format('d/m/Y') }}</td>
                <td>{{ $promotion->enabled ? 'Bật' : 'Tắt' }}</td>
                <td><div class="table-actions">
                    <a class="btn btn-sm btn-outline-shop" href="{{ route('admin.promotions.edit', $promotion) }}">Sửa</a>
                    <form method="post" action="{{ route('admin.promotions.destroy', $promotion) }}" data-confirm="Xóa mã khuyến mãi này?">
                        @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Xóa</button>
                    </form>
                </div></td>
            </tr>
        @empty
            <tr><td colspan="6">Chưa có mã khuyến mãi.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $promotions->links('pagination::bootstrap-5') }}</div>
@endsection
