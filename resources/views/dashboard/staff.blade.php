@extends('layout')
@section('title', 'Bảng điều khiển nhân viên · An Tâm')
@section('content')
<div class="workspace-title"><div><h1>Bảng điều khiển nhân viên</h1><p>Theo dõi đơn hàng, tồn kho và hoạt động đổi trả.</p></div><a class="btn btn-shop" href="{{ route('staff.orders.index') }}"><i class="bi bi-receipt"></i> Xử lý đơn hàng</a></div>
<h2 class="h5">Vận hành đơn hàng</h2>
<div class="operation-grid">
    @foreach ([
        ['Đơn chờ xác nhận', $pending, 'inbox', 'blue', route('staff.orders.index', ['status' => 'pending'])],
        ['Đơn đang chuẩn bị', $preparing, 'box-seam', 'amber', route('staff.orders.index', ['status' => 'confirmed'])],
        ['Đơn đang giao', $shipping, 'truck', 'mint', route('staff.orders.index', ['status' => 'shipping'])],
        ['Giao thất bại, chờ về kho', $failed, 'truck', 'rose', route('staff.orders.index', ['status' => 'delivery_failed'])],
        ['Yêu cầu đổi trả', $returns, 'arrow-return-left', 'lavender', route('staff.returns.index', ['status' => 'pending'])],
    ] as [$label, $value, $icon, $tone, $url])
        <div class="workspace-panel metric-card"><span class="metric-icon tone-{{ $tone }}"><i class="bi bi-{{ $icon }}"></i></span><div><p><a href="{{ $url }}">{{ $label }}</a></p><strong>{{ $value }}</strong></div></div>
    @endforeach
</div>
<h2 class="h5 mt-4">Cảnh báo kho</h2>
<div class="operation-grid">
    @foreach ([
        ['Lô sắp hết hạn', $soon, 'calendar2-week', 'amber', 'soon'],
        ['Lô hết hạn còn tồn', $expired, 'exclamation-triangle', 'rose', 'expired'],
        ['Tồn kho thấp', $low, 'boxes', 'blue', 'low'],
    ] as [$label, $value, $icon, $tone, $filter])
        <div class="workspace-panel metric-card"><span class="metric-icon tone-{{ $tone }}"><i class="bi bi-{{ $icon }}"></i></span><div><p><a href="{{ route('staff.inventory.index', ['stock' => $filter]) }}">{{ $label }}</a></p><strong>{{ $value }}</strong></div></div>
    @endforeach
</div>
<section class="workspace-panel mt-4 p-3">
    <header class="panel-heading"><h2>Đơn cần xử lý</h2><a href="{{ route('staff.orders.index') }}">Xem tất cả</a></header>
    <div class="table-responsive"><table class="table dashboard-table mb-0"><thead><tr><th>Mã đơn</th><th>Người nhận</th><th>Trạng thái</th></tr></thead><tbody>
        @forelse ($queue as $order)
            <tr><td><a href="{{ route('staff.orders.show', $order) }}">#{{ $order->id }}</a></td><td>{{ $order->recipient }}</td><td><span class="workflow-badge workflow-{{ $order->status->value }}">{{ $order->status->label() }}</span></td></tr>
        @empty<tr><td colspan="3">Chưa có đơn cần xử lý.</td></tr>@endforelse
    </tbody></table></div>
</section>
@endsection
