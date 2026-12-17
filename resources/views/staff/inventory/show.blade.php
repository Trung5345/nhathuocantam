@extends('layout')
@section('title', 'Số lô và tồn kho · An Tâm')
@section('content')
@php($ops = request()->routeIs('admin.*') ? 'admin' : 'staff')
@php($canPerformWork = Gate::allows('perform-work'))

<a class="back-link" href="{{ route($ops.'.inventory.index') }}">Về danh sách kho</a>
<div class="d-flex flex-wrap align-items-center gap-3 mb-2">
    <div class="catalog-detail-thumb">@include('catalog.image', ['eager' => true])</div>
    <div><h1 class="text-break">{{ $product->name }}</h1><span class="text-secondary">{{ $product->product_type->label() }} @if ($product->registration_number) · {{ $product->registration_number }} @endif</span></div>
</div>
<p class="text-secondary">{{ $product->sku }} · Tổng tồn {{ $product->stock }} · Có thể bán {{ $product->sellableStock() }} · Chưa theo lô {{ $legacyStock }}</p>
@if ($canPerformWork)
<div class="row g-3 mt-1">
    <div class="col-lg-6"><section class="order-panel h-100">
        <h2>Nhập kho</h2>
        <form method="post" action="{{ route($ops.'.inventory.receive', $product) }}" class="d-grid gap-3">
            @csrf
            <div><label class="form-label" for="lot">Số lô</label><input class="form-control" id="lot" name="lot_number" maxlength="60" value="{{ old('lot_number') }}" required></div>
            <div><label class="form-label" for="expiry">Hạn sử dụng</label><input class="form-control" id="expiry" name="expires_on" type="date" min="{{ $today }}" value="{{ old('expires_on') }}" required></div>
            <div><label class="form-label" for="receive-quantity">Số lượng nhập</label><input class="form-control" id="receive-quantity" name="quantity" type="number" min="1" max="100000" required></div>
            <div><label class="form-label" for="receive-note">Ghi chú nhập</label><input class="form-control" id="receive-note" name="note" maxlength="300"></div>
            <div><button class="btn btn-shop" type="submit">Nhập kho</button></div>
        </form>
    </section></div>
    <div class="col-lg-6"><section class="order-panel h-100">
        <h2>Xuất kho</h2>
        <form method="post" action="{{ route($ops.'.inventory.issue', $product) }}" class="d-grid gap-3">
            @csrf
            <div><label class="form-label" for="batch">Chọn tồn xuất</label>
                <select class="form-select" id="batch" name="batch_id">
                    @if ($legacyStock > 0)<option value="">Tồn chưa theo lô ({{ $legacyStock }})</option>@endif
                    @foreach ($batches->where('quantity', '>', 0) as $batch)
                        <option value="{{ $batch->id }}">{{ $batch->lot_number }} · {{ $batch->quantity }} đơn vị</option>
                    @endforeach
                    @if ($product->stock === 0)<option value="">Không còn tồn</option>@endif
                </select>
            </div>
            <div><label class="form-label" for="issue-quantity">Số lượng xuất</label><input class="form-control" id="issue-quantity" name="quantity" type="number" min="1" max="100000" required></div>
            <div><label class="form-label" for="issue-note">Lý do xuất</label><input class="form-control" id="issue-note" name="note" maxlength="300" required></div>
            <div><button class="btn btn-shop" type="submit" @disabled($product->stock === 0)>Xuất kho</button></div>
        </form>
    </section></div>
</div>
@endif

<h2 class="h4 mt-4">Số lô và hạn sử dụng</h2>
<div class="table-responsive table-panel">
    <table class="table align-middle mb-0">
        <thead><tr><th>Số lô</th><th>Hạn sử dụng</th><th>Số lượng</th><th>Trạng thái</th>@if ($canPerformWork)<th>Thao tác</th>@endif</tr></thead>
        <tbody>
        @forelse ($batches as $batch)
            <tr>
                <td>{{ $batch->lot_number }}</td><td>{{ $batch->expires_on->format('d/m/Y') }}</td><td>{{ $batch->quantity }}</td>
                <td>{{ $batch->expires_on->toDateString() < $today ? 'Hết hạn' : 'Còn hạn' }}</td>
                @if ($canPerformWork)
                    <td>
                        @include('partials.record-actions', [
                            'editUrl' => route($ops.'.inventory.batches.edit', [$product, $batch]),
                            'recordName' => 'lô '.$batch->lot_number,
                        ])
                    </td>
                @endif
            </tr>
        @empty
            <tr><td colspan="{{ $canPerformWork ? 5 : 4 }}">Sản phẩm chưa có lô.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<h2 class="h4 mt-4">Nhật ký kho</h2>
<div class="table-responsive table-panel">
    <table class="table align-middle mb-0">
        <thead><tr><th>Thời gian</th><th>Thao tác</th><th>Số lô</th><th>Thay đổi</th><th>Ghi chú / Đơn hàng</th></tr></thead>
        <tbody>
        @forelse ($movements as $movement)
            <tr>
                <td class="text-nowrap">{{ $movement->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</td>
                <td>{{ $movement->kindLabel() }}</td><td>{{ $movement->lot_number ?? 'Chưa theo lô' }}</td>
                <td>{{ $movement->quantity > 0 ? '+' : '' }}{{ $movement->quantity }}</td>
                <td>{{ $movement->note ?? '' }} @if ($movement->order_id)<a href="{{ route($ops.'.orders.show', $movement->order_id) }}">Đơn #{{ $movement->order_id }}</a>@endif</td>
            </tr>
        @empty
            <tr><td colspan="5">Chưa có biến động kho.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $movements->links('pagination::bootstrap-5') }}</div>
@endsection
