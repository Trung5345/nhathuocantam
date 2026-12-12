@extends('layout')
@section('title', 'Bảng điều khiển dược sĩ · An Tâm')
@section('content')
<div class="workspace-title"><div><h1>Bảng điều khiển dược sĩ</h1><p>Tiếp nhận đơn thuốc, kiểm tra thông tin và phản hồi.</p></div><a class="btn btn-shop" href="{{ route('pharmacist.catalog.index') }}"><i class="bi bi-search"></i> Tra cứu thuốc</a></div>
<div class="row g-3">
    @foreach ([['pending','Chờ kiểm tra',$pending,'clipboard2'],['processing','Đang xử lý',$processing,'hourglass-split'],['information_needed','Chờ bổ sung',$waiting,'chat-dots'],['answered','Đã phản hồi',$answered,'check2-circle']] as [$filter,$label,$count,$icon])
        <div class="col-6 col-lg-3"><div class="workspace-panel metric-card">
            <span class="metric-icon tone-blue"><i class="bi bi-{{ $icon }}"></i></span>
            <div><a href="{{ route('pharmacist.consultations.index', ['status' => $filter]) }}">{{ $label }}</a><strong>{{ $count }}</strong></div>
        </div></div>
    @endforeach
</div>
<section class="workspace-panel mt-4 p-3">
    <header class="panel-heading"><h2>Yêu cầu gần đây</h2><a href="{{ route('pharmacist.consultations.index') }}">Xem tất cả</a></header>
    <div class="table-responsive"><table class="table dashboard-table mb-0"><thead><tr><th>Yêu cầu</th><th>Khách hàng</th><th>Trạng thái</th></tr></thead><tbody>
        @forelse ($recent as $item)
            <tr><td><a href="{{ route('pharmacist.consultations.show', $item) }}">{{ $item->subject }}</a></td><td>{{ $item->customer->name }}</td><td><span class="workflow-badge workflow-{{ $item->workflow_status }}">{{ $item->statusLabel() }}</span></td></tr>
        @empty<tr><td colspan="3">Chưa có yêu cầu tư vấn.</td></tr>@endforelse
    </tbody></table></div>
</section>
@endsection
