@extends('layout')
@section('title', 'Đổi trả · An Tâm')
@section('content')
@php($canPerformWork = Gate::allows('perform-work'))
<h1>Yêu cầu đổi trả</h1>
<form class="admin-search"><label class="visually-hidden" for="return-status">Trạng thái</label><select name="status" id="return-status" class="form-select">
    @foreach (['' => 'Tất cả'] + \App\Models\OrderReturn::STATUS_LABELS as $value=>$label)<option value="{{ $value }}" @selected($status===$value)>{{ $label }}</option>@endforeach
</select><button class="btn btn-outline-shop" type="submit">Lọc</button></form>
<div class="table-responsive table-panel"><table class="table align-middle mb-0"><thead><tr><th>Đơn hàng</th><th>Lý do</th><th>Trạng thái</th><th>Xử lý</th></tr></thead><tbody>
@forelse ($returns as $return)
<tr>
    <td><a href="{{ route('staff.orders.show', $return->order) }}">#{{ $return->order_id }}</a></td>
    <td class="text-break">
        {{ $return->reason }}
        @if ($return->requested_items !== null)
            <ul class="list-unstyled small mt-2 mb-0">
                @foreach ($return->order->items as $item)
                    @if (isset($return->requested_items[$item->id]))
                        <li>{{ $item->product_name }} · Yêu cầu {{ $return->requested_items[$item->id] }}
                            @if ($return->received_items !== null) · Đã nhận {{ $return->received_items[$item->id] ?? 0 }} @endif
                        </li>
                    @endif
                @endforeach
            </ul>
        @endif
    </td>
    <td><span class="badge text-bg-light">{{ $return->statusLabel() }}</span></td>
    <td>@if ($canPerformWork && $return->status === 'pending')
        <form method="post" action="{{ route('staff.returns.update', $return) }}" class="d-grid gap-2 return-form">
            @csrf @method('PATCH')
            <select name="status" class="form-select" aria-label="Kết quả"><option value="approved">Chấp nhận</option><option value="rejected">Từ chối</option></select>
            <input name="resolution" class="form-control" placeholder="Hướng xử lý" aria-label="Hướng xử lý" required maxlength="1500">
            <button type="submit" class="btn btn-shop">Lưu kết quả</button>
        </form>
    @elseif ($canPerformWork && $return->status === 'approved')
        <form method="post" action="{{ route('staff.returns.update', $return) }}" class="d-grid gap-2 return-form">
            @csrf @method('PATCH')
            <input type="hidden" name="status" value="received">
            <input name="receipt_note" class="form-control" placeholder="Tình trạng hàng khi nhận" aria-label="Tình trạng hàng khi nhận" required maxlength="1500">
            @if ($return->requested_items === null)
                <label><input class="form-check-input" type="checkbox" name="restock" value="1"> Nhập lại toàn bộ hàng đủ điều kiện</label>
            @else
                <fieldset>
                    <legend class="h6">Số lượng thực nhận</legend>
                    @php($requestedProducts = $return->order->items->whereIn('id', array_keys($return->requested_items)))
                    @foreach ($requestedProducts as $item)
                        <label class="form-label" for="received-{{ $return->id }}-{{ $item->id }}">{{ $item->product_name }}</label>
                        <input class="form-control mb-2" id="received-{{ $return->id }}-{{ $item->id }}" name="received_items[{{ $item->id }}]" type="number" min="0" max="{{ $return->requested_items[$item->id] }}" value="{{ old('received_items.'.$item->id, $return->requested_items[$item->id]) }}" required>
                    @endforeach
                </fieldset>
                <fieldset>
                    <legend class="h6">Số lượng nhập lại theo lô</legend>
                    @forelse ($return->order->saleMovements->whereIn('product_id', $requestedProducts->pluck('product_id')->filter()) as $movement)
                        <label class="form-label" for="restock-{{ $movement->id }}">{{ $movement->product_name }} · Lô {{ $movement->batch->lot_number }}</label>
                        <input class="form-control mb-2" id="restock-{{ $movement->id }}" name="restock_items[{{ $movement->id }}]" type="number" min="0" max="{{ -$movement->quantity }}" value="{{ old('restock_items.'.$movement->id, 0) }}" required>
                    @empty
                        <small class="text-secondary">Đơn không có lô còn hạn để nhập lại.</small>
                    @endforelse
                </fieldset>
            @endif
            <button type="submit" class="btn btn-shop">Xác nhận đã nhận hàng</button>
        </form>
    @elseif ($canPerformWork && $return->status === 'received')
        <form method="post" action="{{ route('staff.returns.update', $return) }}" class="d-grid gap-2 return-form">
            @csrf @method('PATCH')
            <input type="hidden" name="status" value="refunded">
            @php($refundLimit = $return->refundLimit())
            <small class="text-secondary">Tối đa {{ number_format($refundLimit, 0, ',', '.') }} đ</small>
            <input name="refund_amount" type="number" class="form-control" placeholder="Số tiền hoàn (đ)" aria-label="Số tiền hoàn (đ)" min="{{ $refundLimit > 0 ? 1 : 0 }}" max="{{ $refundLimit }}" value="{{ $refundLimit }}" required>
            <input name="refund_note" class="form-control" placeholder="Ghi chú hoàn tiền" aria-label="Ghi chú hoàn tiền" required maxlength="1500">
            <button type="submit" class="btn btn-shop">Ghi nhận hoàn tiền mô phỏng</button>
        </form>
    @elseif ($return->status === 'refunded')
        {{ number_format($return->refund_amount, 0, ',', '.') }} đ · {{ $return->refund_note }}
    @else
        {{ $return->resolution }}
    @endif</td>
</tr>
@empty<tr><td colspan="4">Chưa có yêu cầu phù hợp.</td></tr>@endforelse
</tbody></table></div>
<div class="mt-3">{{ $returns->links('pagination::bootstrap-5') }}</div>
@endsection
