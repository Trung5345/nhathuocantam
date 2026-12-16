@extends('layout')
@section('title', ($shift->exists ? 'Sửa ca làm việc' : 'Phân ca làm việc').' · An Tâm')
@section('content')
@php($back = route('admin.schedule.index', ['week' => $week->toDateString()]))
<a class="back-link" href="{{ $back }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Về lịch làm việc</a>
<div class="workspace-title">
    <div><h1>{{ $shift->exists ? 'Sửa ca làm việc' : 'Phân ca làm việc' }}</h1><p>Giờ Việt Nam</p></div>
</div>

@if ($assignees->isEmpty())
    <section class="form-panel">
        <p>Chưa có tài khoản nhân viên hoặc dược sĩ để phân ca.</p>
        <a class="btn btn-shop" href="{{ route('admin.accounts.create') }}">Tạo tài khoản</a>
    </section>
@else
    <form class="form-panel" method="post" action="{{ $shift->exists ? route('admin.schedule.update', $shift) : route('admin.schedule.store') }}">
        @csrf
        @if ($shift->exists) @method('PATCH') @endif
        <div class="mb-3">
            <label class="form-label" for="shift-assignee">Nhân viên hoặc dược sĩ</label>
            <select class="form-select" id="shift-assignee" name="user_id" required>
                <option value="">Chọn người làm việc</option>
                @foreach ($assignees as $assignee)
                    <option value="{{ $assignee->id }}" @selected((string) old('user_id', $shift->user_id) === (string) $assignee->id)>
                        {{ $assignee->name }} · {{ $assignee->roleLabel() }} · {{ $assignee->email }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-12 col-md-6">
                <label class="form-label" for="shift-starts">Bắt đầu</label>
                <input class="form-control" id="shift-starts" name="starts_at" type="datetime-local"
                    value="{{ old('starts_at', $shift->starts_at?->timezone($shift::TIMEZONE)->format('Y-m-d\TH:i')) }}" required>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label" for="shift-ends">Kết thúc</label>
                <input class="form-control" id="shift-ends" name="ends_at" type="datetime-local"
                    value="{{ old('ends_at', $shift->ends_at?->timezone($shift::TIMEZONE)->format('Y-m-d\TH:i')) }}" required>
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label" for="shift-note">Ghi chú công việc</label>
            <textarea class="form-control" id="shift-note" name="note" maxlength="300" rows="3">{{ old('note', $shift->note) }}</textarea>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-shop" type="submit">Lưu ca</button>
            <a class="btn btn-outline-shop" href="{{ $back }}">Hủy</a>
        </div>
    </form>
@endif
@endsection
