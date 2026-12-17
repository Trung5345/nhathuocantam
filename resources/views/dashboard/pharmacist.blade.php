@extends('layout')
@section('title', 'Bảng điều khiển dược sĩ · An Tâm')
@section('content')
<div class="workspace-title"><div><h1>Bảng điều khiển dược sĩ</h1><p>Tiếp nhận đơn thuốc, kiểm tra thông tin và phản hồi.</p></div><a class="btn btn-shop" href="{{ route('pharmacist.catalog.index') }}"><i class="bi bi-search" aria-hidden="true"></i> Tra cứu thuốc</a></div>
<section class="workspace-metrics" aria-label="Trạng thái yêu cầu tư vấn">
    @foreach ([
        ['pending', 'Chờ kiểm tra', $pending, 'clipboard2', 'violet'],
        ['processing', 'Đang xử lý', $processing, 'hourglass-split', 'blue'],
        ['information_needed', 'Chờ bổ sung', $waiting, 'chat-dots', 'amber'],
        ['answered', 'Đã phản hồi', $answered, 'check2-circle', 'teal'],
    ] as [$filter, $label, $value, $icon, $tone])
        @include('dashboard.metric', ['url' => route('pharmacist.consultations.index', ['status' => $filter])])
    @endforeach
</section>
<section class="workspace-panel workspace-dashboard-panel" aria-labelledby="pharmacist-recent-requests">
    <header class="panel-heading"><h2 id="pharmacist-recent-requests">Yêu cầu gần đây</h2><a class="panel-link" href="{{ route('pharmacist.consultations.index') }}">Xem tất cả <i class="bi bi-arrow-right" aria-hidden="true"></i></a></header>
    <div class="table-responsive">
        <table class="table dashboard-table mb-0">
            <thead><tr><th scope="col">Yêu cầu</th><th scope="col">Khách hàng</th><th scope="col">Thời gian</th><th scope="col">Trạng thái</th><th scope="col">Thao tác</th></tr></thead>
            <tbody>
                @forelse ($recent as $item)
                    @php($submitted = $item->created_at?->timezone('Asia/Ho_Chi_Minh'))
                    <tr>
                        <td><a href="{{ route('pharmacist.consultations.show', $item) }}">{{ $item->subject }}</a></td>
                        <td>{{ $item->customer->name }}</td>
                        <td>@if ($submitted)<time datetime="{{ $submitted->toIso8601String() }}">{{ $submitted->format('d/m/Y H:i') }}</time>@else — @endif</td>
                        <td><span class="workflow-badge workflow-{{ $item->workflow_status }}">{{ $item->statusLabel() }}</span></td>
                        <td><a class="btn btn-sm btn-outline-shop" href="{{ route('pharmacist.consultations.show', $item) }}" aria-label="Xem yêu cầu {{ $item->subject }}">Xem</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5">Chưa có yêu cầu tư vấn.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
