@extends('layout')
@section('title', 'Khuyến mãi · An Tâm')
@section('content')
<section class="form-panel">
    <h1>{{ $promotion->exists ? 'Sửa khuyến mãi' : 'Thêm khuyến mãi' }}</h1>
    <form method="post" action="{{ $promotion->exists ? route('admin.promotions.update', $promotion) : route('admin.promotions.store') }}" class="d-grid gap-3">
        @csrf
        @if ($promotion->exists) @method('PUT') @endif
        <div><label class="form-label" for="name">Tên chương trình</label><input class="form-control" id="name" name="name" value="{{ old('name', $promotion->name) }}" maxlength="150" required></div>
        <div class="row g-3">
            <div class="col-sm-8"><label class="form-label" for="code">Mã khuyến mãi</label><input class="form-control" id="code" name="code" value="{{ old('code', $promotion->code) }}" maxlength="32" required></div>
            <div class="col-sm-4"><label class="form-label" for="discount_percent">Phần trăm giảm</label><input class="form-control" id="discount_percent" name="discount_percent" value="{{ old('discount_percent', $promotion->discount_percent) }}" type="number" min="1" max="100" required></div>
            <div class="col-sm-6"><label class="form-label" for="starts_on">Ngày bắt đầu</label><input class="form-control" id="starts_on" name="starts_on" value="{{ old('starts_on', $promotion->starts_on?->toDateString()) }}" type="date" required></div>
            <div class="col-sm-6"><label class="form-label" for="ends_on">Ngày kết thúc</label><input class="form-control" id="ends_on" name="ends_on" value="{{ old('ends_on', $promotion->ends_on?->toDateString()) }}" type="date" required></div>
        </div>
        <div class="form-check">
            <input type="hidden" name="enabled" value="0">
            <input class="form-check-input" type="checkbox" id="enabled" name="enabled" value="1" @checked(old('enabled', $promotion->enabled))>
            <label class="form-check-label" for="enabled">Bật mã khuyến mãi</label>
        </div>
        <div><button class="btn btn-shop" type="submit">Lưu</button> <a class="btn btn-outline-shop" href="{{ route('admin.promotions.index') }}">Hủy</a></div>
    </form>
</section>
@endsection
