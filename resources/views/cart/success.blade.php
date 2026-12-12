@extends('layout')
@section('title', 'Đặt hàng thành công · An Tâm')
@section('content')
<div class="form-panel text-center mx-auto">
    <i class="bi bi-check-circle-fill text-success fs-1" aria-hidden="true"></i>
    <h1 class="mt-3">Đặt hàng thành công</h1>
    <p>Đơn #{{ $order->id }} · Thanh toán khi nhận hàng (COD)</p>
    <p class="text-secondary">Đơn hàng mô phỏng đã được tiếp nhận. Bạn có thể theo dõi trạng thái trong tài khoản.</p>
    <div class="d-flex flex-wrap justify-content-center gap-2">
        <a class="btn btn-shop" href="{{ route('orders.show', $order) }}">Theo dõi đơn hàng</a>
        <a class="btn btn-outline-shop" href="{{ route('products.index') }}">Tiếp tục mua hàng</a>
    </div>
</div>
@endsection
