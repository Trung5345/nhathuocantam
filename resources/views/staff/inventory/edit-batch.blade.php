@extends('layout')
@section('title', 'Sửa lô hàng · An Tâm')
@section('content')
@php($ops = request()->routeIs('admin.*') ? 'admin' : 'staff')

<a class="back-link" href="{{ route($ops.'.inventory.show', $product) }}">Về tồn kho sản phẩm</a>
<section class="form-panel">
    <h1>Sửa thông tin lô</h1>
    <p>{{ $product->name }} · {{ $batch->quantity }} đơn vị</p>
    <form method="post" action="{{ route($ops.'.inventory.batches.update', [$product, $batch]) }}" class="d-grid gap-3">
        @csrf @method('PATCH')
        <div><label class="form-label" for="lot_number">Số lô</label><input class="form-control" id="lot_number" name="lot_number" maxlength="60" value="{{ old('lot_number', $batch->lot_number) }}" required></div>
        <div><label class="form-label" for="expires_on">Hạn sử dụng</label><input class="form-control" id="expires_on" name="expires_on" type="date" value="{{ old('expires_on', $batch->expires_on->toDateString()) }}" required></div>
        <div><label class="form-label" for="note">Lý do chỉnh sửa</label><input class="form-control" id="note" name="note" maxlength="130" value="{{ old('note') }}" required></div>
        <div><button class="btn btn-shop" type="submit">Lưu thông tin</button></div>
    </form>
</section>
@endsection
