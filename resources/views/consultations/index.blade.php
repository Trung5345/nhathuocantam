@extends('layout')
@section('title', 'Tư vấn đơn thuốc · An Tâm')
@section('content')
<a class="back-link" href="{{ route(auth()->user()->dashboardRoute()) }}">Về bảng điều khiển</a>
<div class="section-heading">
    <h1>{{ $pharmacist ? 'Yêu cầu tư vấn đơn thuốc' : 'Tư vấn đơn thuốc của tôi' }}</h1>
    @unless ($pharmacist)<a class="btn btn-shop" href="{{ route('consultations.create') }}">Gửi yêu cầu</a>@endunless
</div>
@if ($pharmacist)
    <nav class="admin-nav" aria-label="Phạm vi phụ trách">
        <a class="{{ $mine ? '' : 'active' }}" href="{{ route('pharmacist.consultations.index') }}">Tất cả ca</a>
        <a class="{{ $mine ? 'active' : '' }}" href="{{ route('pharmacist.consultations.index', ['mine' => 1]) }}">Ca của tôi</a>
    </nav>
@endif
<nav class="admin-nav" aria-label="Lọc yêu cầu">
    @foreach (['' => 'Tất cả', 'pending' => 'Chờ dược sĩ', 'processing' => 'Đang xử lý', 'information_needed' => 'Chờ bổ sung', 'answered' => 'Đã phản hồi'] as $value => $label)
        <a class="{{ $status === $value ? 'active' : '' }}" href="{{ route($pharmacist ? 'pharmacist.consultations.index' : 'consultations.index', array_filter(['status' => $value, 'mine' => $mine ? 1 : null])) }}">{{ $label }}</a>
    @endforeach
</nav>
<div class="table-responsive table-panel">
    <table class="table align-middle mb-0">
        <thead><tr><th>Yêu cầu</th>@if ($pharmacist)<th>Khách hàng</th><th>Phụ trách</th>@endif<th>Ngày gửi</th><th>Trạng thái</th></tr></thead>
        <tbody>
            @forelse ($consultations as $consultation)
                <tr>
                    <td><a class="text-decoration-none" href="{{ route($pharmacist ? 'pharmacist.consultations.show' : 'consultations.show', $consultation) }}">{{ $consultation->subject }}</a></td>
                    @if ($pharmacist)<td>{{ $consultation->customer->name }}</td><td>{{ $consultation->assignee?->name ?? "Chưa phân công" }}</td>@endif
                    <td class="text-nowrap">{{ $consultation->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</td>
                    <td><span class="workflow-badge workflow-{{ $consultation->workflow_status }}">{{ $consultation->statusLabel() }}</span></td>
                </tr>
            @empty
                <tr><td colspan="{{ $pharmacist ? 5 : 3 }}">Chưa có yêu cầu phù hợp.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $consultations->links('pagination::bootstrap-5') }}</div>
@endsection
