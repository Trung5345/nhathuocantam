<div class="chart-height" data-chart-panel>
    <canvas hidden data-revenue-chart="{{ json_encode(array_values($revenueDays), JSON_THROW_ON_ERROR) }}"
        @isset($chartStyle) data-chart-style="{{ $chartStyle }}" @endisset
        role="img" aria-label="Biểu đồ doanh thu theo ngày"></canvas>
    <p data-chart-fallback>Doanh thu kỳ này: {{ number_format($periodRevenue, 0, ',', '.') }} ₫</p>
</div>
@once
    @push('scripts')
        <script src="{{ asset('vendor-ui/chart.umd.min.js') }}" defer></script>
        <script src="{{ asset('charts.js') }}" defer></script>
    @endpush
@endonce
