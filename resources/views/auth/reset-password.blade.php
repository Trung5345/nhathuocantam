@extends('layout')
@section('title', 'Đặt lại mật khẩu · An Tâm')
@section('content')
<section class="form-panel auth-panel">
    <h1>Đặt lại mật khẩu</h1>
    <form action="{{ route('password.update') }}" method="post" class="d-grid gap-3">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label class="form-label" for="reset-email">Email</label>
            <input class="form-control" id="reset-email" name="email" type="email" autocomplete="email" maxlength="255" value="{{ old('email', $email) }}" required>
        </div>
        <div>
            <label class="form-label" for="reset-password">Mật khẩu mới</label>
            <input class="form-control" id="reset-password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>
        </div>
        <div>
            <label class="form-label" for="reset-confirmation">Nhập lại mật khẩu mới</label>
            <input class="form-control" id="reset-confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>
        </div>
        <button class="btn btn-shop" type="submit">Đặt lại mật khẩu</button>
    </form>
    <p class="mt-4 mb-0"><a href="{{ route('password.request') }}">Yêu cầu liên kết mới</a></p>
</section>
@endsection
