@extends('layout')
@section('title', 'Đơn hàng của tôi · An Tâm')

@section('content')
<div class="section-heading"><h1>Đơn hàng của tôi</h1><a class="btn btn-outline-shop" href="{{ route('home') }}#san-pham">Xem sản phẩm</a></div>
<div class="d-grid gap-3">
    @forelse ($orders as $order)
        <article class="order-panel">
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                <h2><a href="{{ route('orders.show', $order) }}">Đơn #{{ $order->id }}</a></h2>
                <span class="text-secondary">{{ $order->status->label() }} · {{ $order->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</span>
            </div>
            <ul class="list-unstyled mb-3">
                @foreach ($order->items as $item)
                    <li class="d-flex justify-content-between gap-3"><span>{{ $item->product_name }} × {{ $item->quantity }}</span><span class="text-nowrap">{{ number_format($item->price * $item->quantity, 0, ',', '.') }} đ</span></li>
                @endforeach
            </ul>
            @if ($order->promotion_code)<p class="mb-1">Giảm giá ({{ $order->promotion_code }}) · {{ number_format($order->discount_amount, 0, ',', '.') }} đ</p>@endif
            <p class="mb-1">{{ $order->recipient }} · {{ $order->shippingAddress() }}</p>
            <strong>Tổng cộng {{ number_format($order->total, 0, ',', '.') }} đ</strong>
        </article>
    @empty
        <p class="empty-state">Bạn chưa có đơn hàng.</p>
    @endforelse
</div>
<div class="mt-3">{{ $orders->links('pagination::bootstrap-5') }}</div>
@endsection
