@extends('layout')
@php($registering = request()->routeIs('register'))
@section('title', ($registering ? 'Đăng ký' : 'Đăng nhập').' · Nhà thuốc An Tâm')

@section('content')
<section class="form-panel auth-panel">
    <h1>{{ $registering ? 'Tạo tài khoản' : 'Đăng nhập' }}</h1>
    <form action="{{ route($registering ? 'register.store' : 'login.store') }}" method="post" class="d-grid gap-3" novalidate>
        @csrf
        @if ($registering)
            <div><label class="form-label" for="name">Họ và tên</label><input @class(['form-control', 'is-invalid' => $errors->has('name')]) id="name" name="name" value="{{ old('name') }}" maxlength="100" autocomplete="name" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror required>
                @error('name')<span class="form-field-error" id="name-error">{{ $message }}</span>@enderror
            </div>
        @endif
        <div><label class="form-label" for="email">Email</label><input @class(['form-control', 'is-invalid' => $errors->has('email')]) id="email" name="email" type="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror required>
            @error('email')<span class="form-field-error" id="email-error">{{ $message }}</span>@enderror
        </div>
        @include('partials.password-field', ['name' => 'password', 'id' => 'password', 'label' => 'Mật khẩu', 'autocomplete' => $registering ? 'new-password' : 'current-password'])
        @if ($registering)
            @include('partials.password-field', ['name' => 'password_confirmation', 'id' => 'password_confirmation', 'label' => 'Nhập lại mật khẩu', 'autocomplete' => 'new-password'])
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
