@extends('layout')
@section('title', 'Chi tiết đơn hàng · An Tâm')
@section('content')
@php($ops = request()->routeIs('admin.*') ? 'admin' : 'staff')

<a class="back-link" href="{{ route(auth()->user()->role === 'user' ? 'orders.index' : $ops.'.orders.index') }}">Về danh sách đơn hàng</a>
<div class="section-heading"><h1>Đơn #{{ $order->id }}</h1><span class="workflow-badge workflow-{{ $order->status->value }}">{{ $order->status->label() }}</span></div>
<div class="row g-3">
    <div class="col-lg-7"><article class="order-panel h-100">
        <h2>Sản phẩm và giao hàng</h2>
        <ul class="list-unstyled">
            @foreach ($order->items as $item)
                @include('cart.item', ['product' => $item->product, 'name' => $item->product_name, 'quantity' => $item->quantity, 'price' => $item->price])
            @endforeach
        </ul>
        @if ($order->promotion_code)
            <p>Giảm giá ({{ $order->promotion_code }}) · {{ number_format($order->discount_amount, 0, ',', '.') }} đ</p>
        @endif
        <p><strong>Tổng cộng {{ number_format($order->total, 0, ',', '.') }} đ</strong></p>
        @if ($order->payment_method === 'cod')<p>Thanh toán khi nhận hàng (COD)</p>@endif
        <p class="mb-0">{{ $order->recipient }} · {{ $order->phone }}<br>{{ $order->shippingAddress() }}</p>
    </article></div>
    <div class="col-lg-5"><article class="order-panel h-100">
        <h2>Lịch sử trạng thái</h2>
        @forelse ($order->statusUpdates as $update)
            <div class="border-bottom py-2">
                <strong>{{ $update->status->label() }}</strong>
                <small class="d-block text-secondary">{{ $update->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</small>
                @if ($update->note)<p class="product-description mb-0">{{ $update->note }}</p>@endif
            </div>
        @empty
            <p class="mb-0">Đơn được tạo trước khi hệ thống lưu lịch sử trạng thái.</p>
        @endforelse
    </article></div>
</div>
@can('process', $order)
    @if ($order->status->next() && Gate::allows('perform-work'))
        <section class="form-panel mt-4">
            <h2>Cập nhật trạng thái</h2>
            <form method="post" action="{{ route($ops.'.orders.update', $order) }}" class="d-grid gap-3">
                @csrf @method('PATCH')
                <div><label class="form-label" for="status">Trạng thái mới</label>
                    <select class="form-select" name="status" id="status" required>
                        @foreach ($order->status->next() as $next)
                            <option value="{{ $next->value }}" @selected(old('status') === $next->value)>{{ $next->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="form-label" for="note">Ghi chú gửi khách (bắt buộc khi hủy, giao thất bại hoặc kho nhận lại hàng)</label><input class="form-control" name="note" id="note" maxlength="300" value="{{ old('note') }}"></div>
                <div><button class="btn btn-shop" type="submit">Cập nhật</button></div>
            </form>
        </section>
    @endif
@endcan
@can('cancel', $order)
    @if ($order->status === \App\Enums\OrderStatus::Pending)
        <section class="form-panel mt-4">
            <h2>Hủy đơn hàng</h2>
            <form method="post" action="{{ route('orders.cancel', $order) }}" class="d-grid gap-2">
                @csrf
                <label for="cancel-note" class="form-label">Lý do hủy</label>
                <textarea id="cancel-note" name="note" class="form-control" rows="2" maxlength="300" required>{{ old('note') }}</textarea>
                <div><button type="submit" class="btn btn-outline-danger">Hủy đơn</button></div>
            </form>
        </section>
    @endif
@endcan
@if ($order->returnRequest)
    <section class="form-panel mt-4">
        <h2>Đổi trả</h2><span class="badge text-bg-light">{{ $order->returnRequest->statusLabel() }}</span>
        <p class="mt-2">{{ $order->returnRequest->reason }}</p>
        @if ($order->returnRequest->requested_items !== null)
            <ul class="list-unstyled">
                @foreach ($order->items as $item)
                    @if (isset($order->returnRequest->requested_items[$item->id]))
                        <li>{{ $item->product_name }} · Yêu cầu {{ $order->returnRequest->requested_items[$item->id] }}
                            @if ($order->returnRequest->received_items !== null)
                                · Đã nhận {{ $order->returnRequest->received_items[$item->id] ?? 0 }}
                            @endif
                        </li>
                    @endif
                @endforeach
            </ul>
        @endif
        @if ($order->returnRequest->refund_amount !== null)
            <p class="mb-1">Số tiền hoàn đã ghi nhận {{ number_format($order->returnRequest->refund_amount, 0, ',', '.') }} đ</p>
        @endif
        @if ($order->returnRequest->resolution)<p class="mb-0">{{ $order->returnRequest->resolution }}</p>@endif
    </section>
@elseif (auth()->user()->role === 'user' && $order->status === \App\Enums\OrderStatus::Completed)
    <section class="form-panel mt-4"><h2>Yêu cầu đổi trả</h2>
        <form action="{{ route('orders.returns.store', $order) }}" method="post" class="d-grid gap-2">
            @csrf
            <fieldset class="d-grid gap-2">
                <legend class="h6 mb-0">Sản phẩm và số lượng muốn trả</legend>
                @foreach ($order->items as $item)
                    <div>
                        <label for="return-item-{{ $item->id }}" class="form-label">{{ $item->product_name }} · Đã mua {{ $item->quantity }}</label>
                        <input class="form-control" id="return-item-{{ $item->id }}" type="number" min="0" max="{{ $item->quantity }}" name="quantities[{{ $item->id }}]" value="{{ old('quantities.'.$item->id, 0) }}" required>
                    </div>
                @endforeach
            </fieldset>
            <label for="return-reason" class="form-label">Lý do</label><textarea id="return-reason" class="form-control" rows="3" name="reason" maxlength="1500" required>{{ old('reason') }}</textarea>
            <div><button type="submit" class="btn btn-outline-shop">Gửi yêu cầu</button></div>
        </form>
    </section>
@endif
@endsection
