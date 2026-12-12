@extends('layout')
@section('title', 'Hồ sơ cá nhân · An Tâm')
@section('content')
<section class="form-panel">
    <h1>Hồ sơ cá nhân</h1>
    <p class="text-secondary">{{ $account->roleLabel() }} · {{ $account->email }}</p>
    <form action="{{ route('profile.update') }}" method="post" class="d-grid gap-3">
        @csrf @method('PATCH')
        <div><label for="profile-name" class="form-label">Họ và tên</label><input class="form-control" id="profile-name" name="name" maxlength="100" required value="{{ old('name', $account->name) }}"></div>
        <div><label for="profile-phone" class="form-label">Số điện thoại</label><input class="form-control" id="profile-phone" type="tel" name="phone" value="{{ old('phone', $account->phone) }}" maxlength="10"></div>
        <div><button class="btn btn-shop" type="submit">Lưu hồ sơ</button></div>
    </form>
</section>
@include('account.password-panel')
@endsection
