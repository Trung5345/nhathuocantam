@extends('layout')
@php($registering = request()->routeIs('register'))
@section('title', ($registering ? 'Đăng ký' : 'Đăng nhập').' · Nhà thuốc An Tâm')

@section('content')
<section class="form-panel auth-panel">
    <h1>{{ $registering ? 'Tạo tài khoản' : 'Đăng nhập' }}</h1>
    <form action="{{ route($registering ? 'register.store' : 'login.store') }}" method="post" class="d-grid gap-3">
        @csrf
        @if ($registering)
            <div><label class="form-label" for="name">Họ và tên</label><input class="form-control" id="name" name="name" value="{{ old('name') }}" maxlength="100" autocomplete="name" required></div>
        @endif
        <div><label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required></div>
        <div><label class="form-label" for="password">Mật khẩu</label><input class="form-control" id="password" name="password" type="password" autocomplete="{{ $registering ? 'new-password' : 'current-password' }}" @if ($registering) minlength="8" @endif required></div>
        @if ($registering)
            <div><label class="form-label" for="password_confirmation">Nhập lại mật khẩu</label><input class="form-control" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required></div>
        @endif
        <button class="btn btn-shop" type="submit">{{ $registering ? 'Đăng ký' : 'Đăng nhập' }}</button>
    </form>
    @unless ($registering)
        <p class="mt-3 mb-0"><a href="{{ route('password.request') }}">Quên mật khẩu?</a></p>
    @endunless
    <p class="mt-4 mb-0">
        {{ $registering ? 'Đã có tài khoản?' : 'Chưa có tài khoản?' }}
        <a href="{{ route($registering ? 'login' : 'register') }}">{{ $registering ? 'Đăng nhập' : 'Đăng ký' }}</a>
    </p>
</section>
@endsection
