@extends('layout')
@section('title', 'Quên mật khẩu · An Tâm')
@section('content')
<section class="form-panel auth-panel">
    <h1>Quên mật khẩu</h1>
    <p>Nhập email đăng nhập để nhận liên kết đặt lại mật khẩu.</p>
    <form action="{{ route('password.email') }}" method="post" class="d-grid gap-3">
        @csrf
        <div>
            <label class="form-label" for="reset-email">Email</label>
            <input class="form-control" id="reset-email" name="email" type="email" autocomplete="email" maxlength="255" value="{{ old('email') }}" required>
        </div>
        <button class="btn btn-shop" type="submit">Gửi liên kết</button>
    </form>
    <p class="mt-4 mb-0"><a href="{{ route('login') }}">Về trang đăng nhập</a></p>
</section>
@endsection
