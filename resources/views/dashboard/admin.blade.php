@extends('layout')
@section('title', 'Bảng điều khiển quản trị · An Tâm')
@section('content')
<div class="workspace-title">
    <div>
        <h1>Bảng điều khiển quản trị</h1>
        <p>Tổng quan bán hàng và tồn kho Nhà thuốc An Tâm</p>
    </div>
    <time class="dashboard-date" datetime="{{ $today->toDateString() }}">{{ $today->format('d/m/Y') }}</time>
</div>

<section class="metric-grid" aria-label="Chỉ số hoạt động">
    @foreach ([
        ['Doanh thu đơn hoàn tất', number_format($revenue, 0, ',', '.').' đ', '₫', 'mint'],
        ['Đơn hàng', $orders, '▤', 'blue'],
        ['Sản phẩm', $products, '✚', 'lavender'],
        ['Tài khoản', $users, '◎', 'amber'],
        ['Sản phẩm sắp hết', $stock['low']['count'], '!', 'rose'],
    ] as [$label, $value, $icon, $tone])
        <div class="workspace-panel metric-card">
            <span class="metric-icon tone-{{ $tone }}" aria-hidden="true">{{ $icon }}</span>
            <div><p>{{ $label }}</p><strong>{{ $value }}</strong></div>
        </div>
    @endforeach
</section>

<div class="dashboard-grid">
    <section class="workspace-panel revenue-panel" aria-labelledby="revenue-title">
        <header class="panel-heading">
            <div><h2 id="revenue-title">Doanh thu theo ngày</h2><p>Tính theo ngày đơn hoàn tất, trước hoàn tiền</p></div>
            <nav class="period-tabs" aria-label="Khoảng ngày doanh thu">
                @foreach ([7, 14] as $period)
                    <a href="{{ route('admin.dashboard', ['days' => $period]) }}" @if ($period === $days) aria-current="true" @endif>{{ $period }} ngày</a>
                @endforeach
            </nav>
        </header>
        <strong class="period-total">{{ number_format($periodRevenue, 0, ',', '.') }} ₫</strong>
        @include('admin.revenue-chart')
    </section>

    <section class="workspace-panel stock-panel">
        <header class="panel-heading"><div><h2>Tổng quan tồn kho</h2><p>Theo số lượng có thể bán</p></div></header>
        @php($availableEnd = $products ? $stock['available']['count'] / $products * 100 : 0)
        @php($lowEnd = $products ? ($stock['available']['count'] + $stock['low']['count']) / $products * 100 : 0)
        <div class="stock-summary">
            <div @class(['stock-ring', 'stock-ring-empty' => ! $products]) style="--stock-available-end: {{ $availableEnd }}%; --stock-low-end: {{ $lowEnd }}%">
                <canvas hidden data-stock-chart="{{ json_encode(array_values($stock), JSON_THROW_ON_ERROR) }}" role="img" aria-label="Biểu đồ tồn kho"></canvas>
                <div><strong>{{ $products }}</strong><span>Sản phẩm</span></div>
            </div>
            <ul class="stat-legend">
                @foreach ($stock as $segment)
                    <li><i style="--segment: {{ $segment['color'] }}" aria-hidden="true"></i><span>{{ $segment['label'] }}</span><strong>{{ $segment['count'] }}</strong></li>
                @endforeach
            </ul>
        </div>
        <a class="panel-link" href="{{ route('admin.products.index') }}">Xem sản phẩm</a>
    </section>

    <section class="workspace-panel recent-panel">
        <header class="panel-heading"><h2>Đơn hàng gần đây</h2></header>
        <div class="table-responsive">
            <table class="table dashboard-table mb-0">
                <thead><tr><th>Mã đơn</th><th>Ngày đặt</th><th>Trạng thái</th><th class="text-end">Tổng tiền</th></tr></thead>
                <tbody>
                    @forelse ($recentOrders as $order)
                        <tr><td>#{{ $order->id }}</td><td>{{ $order->created_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y') }}</td><td><span class="status-chip">{{ $order->status->label() }}</span></td><td class="text-end">{{ number_format($order->total, 0, ',', '.') }} ₫</td></tr>
                    @empty
                        <tr><td colspan="4" class="panel-empty">Chưa có đơn hàng.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="workspace-panel expiry-panel">
        <header class="panel-heading"><div><h2>Cảnh báo hạn dùng</h2><p>Lô hết hạn hoặc đến hạn trong 30 ngày</p></div></header>
        <ul class="dashboard-list">
            @forelse ($expiring as $batch)
                <li>
                    <div><a href="{{ route('admin.products.edit', $batch->product) }}">{{ $batch->product->name }}</a><small>Lô {{ $batch->lot_number }} · Còn {{ $batch->quantity }}</small></div>
                    <time @class(['status-chip', 'status-expired' => $batch->expires_on->toDateString() < $today->toDateString()]) datetime="{{ $batch->expires_on->toDateString() }}">{{ $batch->expires_on->format('d/m/Y') }}</time>
                </li>
            @empty
                <li class="panel-empty">Chưa có lô cần cảnh báo.</li>
            @endforelse
        </ul>
    </section>

    <section class="workspace-panel best-panel">
        <header class="panel-heading"><div><h2>Sản phẩm bán nhiều</h2><p>Tính theo số lượng trong đơn hoàn tất</p></div></header>
        <ol class="dashboard-list">
            @forelse ($topProducts as $product)
                <li><span>{{ $product->product_name }}</span><strong>{{ $product->units_sold }}</strong></li>
            @empty
                <li class="panel-empty">Chưa có sản phẩm trong đơn hoàn tất.</li>
            @endforelse
        </ol>
    </section>

    <section class="workspace-panel status-panel">
        <header class="panel-heading"><h2>Đơn hàng theo trạng thái</h2></header>
        <ul class="dashboard-list">
            @foreach (\App\Enums\OrderStatus::cases() as $status)
                <li><span>{{ $status->label() }}</span><strong>{{ $statusTotals[$status->value] ?? 0 }}</strong></li>
            @endforeach
        </ul>
    </section>
</div>

<div class="workspace-shortcuts">
    <a href="{{ route('admin.categories.index') }}">Danh mục <strong>{{ $categories }}</strong></a>
    <a href="{{ route('admin.promotions.index') }}">Khuyến mãi đang hiệu lực <strong>{{ $promotions }}</strong></a>
</div>
@endsection
