@extends('layout')
@section('title', 'Tạo tài khoản · An Tâm')
@section('content')
<section class="form-panel">
    <h1>Tạo tài khoản nội bộ</h1>
    <form method="post" action="{{ route('admin.accounts.store') }}" class="d-grid gap-3">
        @csrf
        <div><label class="form-label" for="name">Họ và tên</label><input class="form-control" id="name" name="name" value="{{ old('name') }}" maxlength="100" required></div>
        <div><label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" maxlength="255" autocomplete="off" required></div>
        <div><label class="form-label" for="role">Vai trò</label>
            <select class="form-select" id="role" name="role" required>
                <option value="">Chọn vai trò</option><option value="staff" @selected(old('role') === 'staff')>Nhân viên</option><option value="pharmacist" @selected(old('role') === 'pharmacist')>Dược sĩ</option>
            </select>
        </div>
        <div><label class="form-label" for="password">Mật khẩu</label><input class="form-control" id="password" name="password" type="password" autocomplete="new-password" minlength="8" required></div>
        <div><label class="form-label" for="password_confirmation">Nhập lại mật khẩu</label><input class="form-control" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required></div>
        <div><button class="btn btn-shop" type="submit">Tạo tài khoản</button> <a class="btn btn-outline-shop" href="{{ route('admin.accounts.index') }}">Hủy</a></div>
    </form>
</section>
@endsection
