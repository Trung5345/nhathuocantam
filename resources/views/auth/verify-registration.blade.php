@extends('layout')
@section('title', 'Xác nhận email · Nhà thuốc An Tâm')

@section('content')
<section class="form-panel auth-panel">
    <h1>Xác nhận email</h1>
    <p>Nhập mã 6 chữ số đã gửi tới <strong class="text-break">{{ $email }}</strong>. Mã có hiệu lực trong 10 phút.</p>
    <form action="{{ route('register.confirm') }}" method="post" class="d-grid gap-3" novalidate>
        @csrf
        <div>
            <label class="form-label" for="registration-code">Mã xác nhận</label>
            <input @class(['form-control', 'is-invalid' => $errors->has('code')]) id="registration-code" name="code"
                inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}"
                @error('code') aria-invalid="true" aria-describedby="registration-code-error" @enderror required>
            @error('code')<span class="form-field-error" id="registration-code-error">{{ $message }}</span>@enderror
        </div>
        <button class="btn btn-shop" type="submit">Xác nhận và tạo tài khoản</button>
    </form>
    <form action="{{ route('register.resend') }}" method="post" class="mt-3">
        @csrf
        <button class="btn btn-outline-shop" type="submit">Gửi lại mã</button>
    </form>
    <p class="mt-3 mb-0"><a href="{{ route('register') }}">Dùng email khác</a></p>
</section>
@endsection
