@extends('layout')
@section('title', 'Tài khoản của tôi · An Tâm')
@section('content')
    <header class="customer-welcome">
        <h1>Chào {{ auth()->user()->name }}</h1>
    </header>

    <section class="customer-orders" aria-labelledby="recent-orders-title">
        <div class="customer-orders-header">
            <h2 id="recent-orders-title">Đơn hàng gần đây</h2>
            <a href="{{ route('orders.index') }}">Xem tất cả <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
        @forelse ($orders as $order)
            <a class="customer-order" href="{{ route('orders.show', $order) }}">
                <i class="bi bi-receipt customer-order-icon" aria-hidden="true"></i>
                <span class="customer-order-title">
                    <strong>Đơn #{{ $order->id }}</strong>
                    @if ($order->created_at)
                        <time datetime="{{ $order->created_at->toDateString() }}">{{ $order->created_at->format('d/m/Y') }}</time>
                    @endif
                </span>
                <span class="workflow-badge workflow-{{ $order->status->value }}">{{ $order->status->label() }}</span>
                <strong class="customer-order-price">{{ number_format($order->total, 0, ',', '.') }} đ</strong>
                <i class="bi bi-chevron-right customer-order-arrow" aria-hidden="true"></i>
            </a>
        @empty
            <div class="customer-orders-empty">
                <p>Bạn chưa có đơn hàng.</p>
                <a class="btn btn-primary rounded-pill" href="{{ route('products.index') }}">Xem sản phẩm</a>
            </div>
        @endforelse
    </section>
@endsection
