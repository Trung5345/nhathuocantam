@extends('layout')
@section('title', 'Bảng điều khiển nhân viên · An Tâm')
@section('content')
@php($canProcessOrders = Gate::allows('perform-work'))
<div class="workspace-title"><div><h1>Bảng điều khiển nhân viên</h1><p>Theo dõi đơn hàng, tồn kho và hoạt động đổi trả.</p></div><a class="btn btn-shop" href="{{ route('staff.orders.index') }}"><i class="bi bi-receipt" aria-hidden="true"></i> {{ $canProcessOrders ? 'Xử lý đơn hàng' : 'Xem đơn hàng' }}</a></div>
<h2 class="h5" id="staff-orders-metrics">Vận hành đơn hàng</h2>
<section class="workspace-metrics workspace-metrics-five" aria-labelledby="staff-orders-metrics">
    @foreach ([
        ['Đơn chờ xác nhận', $pending, 'clipboard-check', 'blue', route('staff.orders.index', ['status' => 'pending']), 'Chờ duyệt'],
        ['Đơn đang chuẩn bị', $preparing, 'box-seam', 'amber', route('staff.orders.index', ['status' => 'confirmed']), 'Đóng gói'],
        ['Đơn đang giao', $shipping, 'truck', 'teal', route('staff.orders.index', ['status' => 'shipping']), 'Đang vận chuyển'],
        ['Giao thất bại, chờ về kho', $failed, 'box-arrow-in-down', 'rose', route('staff.orders.index', ['status' => 'delivery_failed']), 'Chờ hoàn kho'],
        ['Yêu cầu đổi trả', $returns, 'arrow-return-left', 'violet', route('staff.returns.index', ['status' => 'pending']), 'Chờ xử lý'],
    ] as [$label, $value, $icon, $tone, $url, $detail])
        @include('dashboard.metric')
    @endforeach
</section>
<h2 class="h5" id="staff-inventory-metrics">Cảnh báo kho</h2>
<section class="workspace-metrics workspace-metrics-three workspace-inventory-metrics" aria-labelledby="staff-inventory-metrics">
    @foreach ([
        ['Lô sắp hết hạn', $soon, 'calendar2-week', 'amber', 'soon'],
        ['Lô hết hạn còn tồn', $expired, 'exclamation-triangle', 'rose', 'expired'],
        ['Tồn kho thấp', $low, 'boxes', 'blue', 'low'],
    ] as [$label, $value, $icon, $tone, $filter])
        @include('dashboard.metric', ['url' => route('staff.inventory.index', ['stock' => $filter]), 'detail' => null])
    @endforeach
</section>
<section class="workspace-panel workspace-dashboard-panel" aria-labelledby="staff-order-queue">
    <header class="panel-heading"><h2 id="staff-order-queue">Đơn cần xử lý</h2><a class="panel-link" href="{{ route('staff.orders.index') }}">Xem tất cả <i class="bi bi-arrow-right" aria-hidden="true"></i></a></header>
    <div class="table-responsive">
        <table class="table dashboard-table mb-0">
            <thead><tr><th scope="col">Mã đơn</th><th scope="col">Người nhận</th><th scope="col">Thời gian</th><th scope="col">Tổng tiền</th><th scope="col">Trạng thái</th><th scope="col">Thao tác</th></tr></thead>
            <tbody>
                @forelse ($queue as $order)
                    @php($placed = $order->created_at?->timezone('Asia/Ho_Chi_Minh'))
                    <tr>
                        <td><a href="{{ route('staff.orders.show', $order) }}">#{{ $order->id }}</a></td>
                        <td>{{ $order->recipient }}</td>
                        <td>@if ($placed)<time datetime="{{ $placed->toIso8601String() }}">{{ $placed->format('d/m/Y H:i') }}</time>@else — @endif</td>
                        <td>{{ number_format($order->total, 0, ',', '.') }} đ</td>
                        <td><span class="workflow-badge workflow-{{ $order->status->value }}">{{ $order->status->label() }}</span></td>
                        <td><a class="btn btn-sm btn-outline-shop" href="{{ route('staff.orders.show', $order) }}" aria-label="Xem đơn hàng #{{ $order->id }}">{{ $canProcessOrders ? 'Xử lý' : 'Xem' }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6">Chưa có đơn cần xử lý.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
