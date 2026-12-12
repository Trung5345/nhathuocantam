@extends('layout')
@section('title', 'Đặt hàng · An Tâm')

@section('content')
<a class="back-link" href="{{ route('cart.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Chỉnh sửa giỏ hàng</a>
<div class="checkout-layout">
<section class="form-panel">
    <h1>Thông tin giao hàng</h1>
    <form class="d-grid gap-3 mt-3" method="post" action="{{ route('orders.store') }}">
        @csrf
        <input type="hidden" name="quoted_total" value="{{ $total - $discount }}">
        <div><label class="form-label" for="recipient">Tên người nhận</label><input class="form-control" id="recipient" name="recipient" value="{{ old('recipient', auth()->user()->name) }}" required maxlength="100" autocomplete="name"></div>
        <div><label class="form-label" for="phone">Số điện thoại (10 chữ số)</label><input class="form-control" id="phone" name="phone" type="tel" value="{{ old('phone', auth()->user()->phone) }}" required pattern="0[0-9]{9}" maxlength="10" autocomplete="tel"></div>
        <div class="row g-3" data-shipping-address>
            <div class="col-12 col-xl-6">
                <label class="form-label" for="province_code">Tỉnh / Thành phố</label>
                <select @class(['form-select', 'is-invalid' => $errors->has('province_code')]) id="province_code" name="province_code" autocomplete="address-level1" data-wards-url="{{ route('provinces.wards', ['province' => '__province__']) }}" required @error('province_code') aria-describedby="province-error" @enderror>
                    <option value="">Chọn tỉnh / thành</option>
                    @foreach ($provinces as $code => $name)
                        <option value="{{ $code }}" @selected(old('province_code') === (string) $code)>{{ $name }}</option>
                    @endforeach
                </select>
                @error('province_code')<div class="invalid-feedback" id="province-error">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-xl-6">
                <label class="form-label" for="ward_code">Phường / Xã / Đặc khu</label>
                <select @class(['form-select', 'is-invalid' => $errors->has('ward_code')]) id="ward_code" name="ward_code" autocomplete="address-level2" aria-describedby="ward-status{{ $errors->has('ward_code') ? ' ward-error' : '' }}" required>
                    <option value="">{{ $wards ? 'Chọn địa phương' : 'Chọn tỉnh trước' }}</option>
                    @foreach ($wards as $code => $name)
                        <option value="{{ $code }}" @selected(old('ward_code') === (string) $code)>{{ $name }}</option>
                    @endforeach
                </select>
                @error('ward_code')<div class="invalid-feedback" id="ward-error">{{ $message }}</div>@enderror
                <small class="text-secondary" id="ward-status" role="status"></small>
                <button class="btn btn-sm btn-link p-0" type="button" data-retry-wards hidden>Tải lại danh sách</button>
            </div>
        </div>
        <div><label class="form-label" for="address">Số nhà, tên đường / thôn, ấp</label><input class="form-control" id="address" name="address" value="{{ old('address') }}" required maxlength="250" autocomplete="street-address"></div>
        <div>
            <label class="form-label" for="promotion_code">Mã khuyến mãi (không bắt buộc)</label>
            <div class="input-group">
                <input class="form-control" id="promotion_code" name="promotion_code" maxlength="32" value="{{ old('promotion_code', $promotion?->code) }}" autocomplete="off">
                <button class="btn btn-outline-shop" type="submit" formaction="{{ route('checkout.promotion') }}" formnovalidate>Áp dụng</button>
            </div>
            @if ($promotion)<small class="text-secondary">Đã áp dụng {{ $promotion->code }}. Để bỏ mã, xóa nội dung ô rồi bấm Áp dụng.</small>@endif
        </div>
        <fieldset class="order-panel"><legend class="h6">Phương thức thanh toán</legend><label><input type="radio" name="payment_method" value="cod" checked required> Thanh toán khi nhận hàng (COD)</label></fieldset>
        <button class="btn btn-shop" type="submit">Xác nhận đơn mô phỏng</button>
    </form>
</section>
<aside class="order-panel checkout-summary">
    <h2>Đơn hàng của bạn</h2>
    <ul class="list-unstyled mt-3">
        @foreach ($cart as $id => $quantity)
            @php($product = $products->get($id))
            @include('cart.item', ['name' => $product->name, 'quantity' => $quantity, 'price' => $product->price, 'unit' => $product->unit])
        @endforeach
    </ul>
    <div class="border-top pt-2 d-flex justify-content-between gap-2"><span>Tạm tính</span><strong class="text-nowrap">{{ number_format($total, 0, ',', '.') }} đ</strong></div>
    @if ($promotion)
        <div class="d-flex justify-content-between gap-2"><span>Giảm giá ({{ $promotion->code }})</span><span class="text-nowrap">−{{ number_format($discount, 0, ',', '.') }} đ</span></div>
    @endif
    <div class="border-top mt-2 pt-2 d-flex justify-content-between gap-2"><strong>Cần trả khi nhận hàng</strong><strong class="text-nowrap">{{ number_format($total - $discount, 0, ',', '.') }} đ</strong></div>
</aside>
</div>
@endsection
