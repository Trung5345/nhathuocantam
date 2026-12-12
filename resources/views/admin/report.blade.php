@extends('layout')
@section('title', 'Báo cáo doanh thu · An Tâm')
@section('content')
<div class="workspace-title">
    <div><h1>Báo cáo doanh thu</h1><p>Tổng hợp giá trị các đơn đã hoàn tất theo ngày, trước hoàn tiền.</p></div>
    <a class="btn btn-shop" href="{{ route('admin.report.export', ['days' => $days]) }}"><i class="bi bi-download" aria-hidden="true"></i> Tải CSV</a>
</div>
<section class="workspace-panel revenue-panel p-3">
    <header class="panel-heading"><h2>Doanh thu theo ngày</h2>
        <nav class="period-tabs" aria-label="Khoảng thời gian">@foreach ([7,14,30] as $period)<a href="{{ route('admin.report', ['days' => $period]) }}" @if ($period === $days) aria-current="true" @endif>{{ $period }} ngày</a>@endforeach</nav>
    </header>
    <strong class="period-total">{{ number_format($periodRevenue, 0, ',', '.') }} ₫</strong>
    @include('admin.revenue-chart')
</section>
<div class="table-responsive table-panel mt-3">
    <table class="table align-middle mb-0"><thead><tr><th>Ngày</th><th class="text-end">Doanh thu</th></tr></thead>
        <tbody>@foreach (array_reverse($revenueDays, true) as $key=>$day)<tr><td>{{ $day['label'] }}</td><td class="text-end">{{ number_format($day['total'], 0, ',', '.') }} ₫</td></tr>@endforeach</tbody>
    </table>
</div>
@endsection
