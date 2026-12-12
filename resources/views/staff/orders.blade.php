@extends('layout')
@section('title', 'Xử lý đơn hàng · An Tâm')
@section('content')
@php($ops = request()->routeIs('admin.*') ? 'admin' : 'staff')

<h1 class="mb-3">Xử lý đơn hàng</h1>
<form class="admin-search" action="{{ route($ops.'.orders.index') }}">
    <input type="search" class="form-control" name="q" aria-label="Tìm mã đơn, tên hoặc điện thoại" placeholder="Mã đơn, tên, điện thoại" value="{{ $term }}">
    <label class="visually-hidden" for="status-filter">Lọc trạng thái</label>
    <select class="form-select" name="status" id="status-filter">
        <option value="">Tất cả trạng thái</option>
        @foreach (\App\Enums\OrderStatus::cases() as $option)
            <option value="{{ $option->value }}" @selected($status === $option)>{{ $option->label() }}</option>
        @endforeach
    </select>
    <button class="btn btn-outline-shop" type="submit">Lọc</button>
</form>
<div class="table-responsive table-panel">
    <table class="table align-middle mb-0">
        <thead><tr><th>Mã đơn</th><th>Người nhận</th><th>Dòng hàng</th><th>Giá trị</th><th>Trạng thái</th></tr></thead>
        <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td><a href="{{ route($ops.'.orders.show', $order) }}">Đơn #{{ $order->id }}</a></td>
                    <td>{{ $order->recipient }}</td><td>{{ $order->items_count }}</td>
                    <td class="text-nowrap">{{ number_format($order->total, 0, ',', '.') }} đ</td>
                    <td><span class="workflow-badge workflow-{{ $order->status->value }}">{{ $order->status->label() }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5">Chưa có đơn hàng phù hợp.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $orders->links('pagination::bootstrap-5') }}</div>
@endsection
