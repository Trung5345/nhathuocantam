@extends('layout')
@section('title', 'Hồ sơ cá nhân · An Tâm')
@section('content')
<div class="workspace-title"><h1>Hồ sơ cá nhân</h1></div>

<div class="work-profile-layout">
    <section class="workspace-panel work-profile-card" aria-labelledby="work-account-heading">
        <div class="work-profile-identity">
            <span class="work-profile-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($account->name, 0, 1)) }}</span>
            <div>
                <h2 id="work-account-heading">{{ $account->name }}</h2>
                <span class="work-profile-role">{{ $account->roleLabel() }}</span>
            </div>
        </div>
        <dl class="work-profile-details">
            <div>
                <dt>Email đăng nhập</dt>
                <dd>{{ $account->email }}</dd>
            </div>
            <div>
                <dt>Mã tài khoản</dt>
                <dd>{{ $prefix }}-{{ str_pad((string) $account->id, 5, '0', STR_PAD_LEFT) }}</dd>
            </div>
            @if ($account->created_at)
                <div>
                    <dt>Ngày tạo tài khoản</dt>
                    <dd><time datetime="{{ $account->created_at->toAtomString() }}">{{ $account->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y') }}</time></dd>
                </div>
            @endif
        </dl>
    </section>

    <form action="{{ route('profile.update') }}" method="post" class="workspace-panel work-profile-card work-profile-form">
        @csrf @method('PATCH')
        <fieldset class="work-profile-fields">
            <legend>Thông tin liên hệ</legend>
            <div>
                <label for="profile-name" class="form-label">Họ và tên</label>
                <input class="form-control" id="profile-name" name="name" autocomplete="name" maxlength="100" value="{{ old('name', $account->name) }}" required>
            </div>
            <div>
                <label for="profile-phone" class="form-label">Số điện thoại</label>
                <input class="form-control" id="profile-phone" name="phone" type="tel" autocomplete="tel" maxlength="10" pattern="0[0-9]{9}" value="{{ old('phone', $account->phone) }}">
            </div>
        </fieldset>

        <fieldset class="work-profile-fields">
            <legend>Thông tin công việc</legend>
            <div>
                <label for="profile-department" class="form-label">Bộ phận</label>
                <input class="form-control" id="profile-department" name="department" maxlength="100" value="{{ old('department', $account->department) }}">
            </div>
            <div>
                <label for="profile-location" class="form-label">Nơi làm việc</label>
                <input class="form-control" id="profile-location" name="work_location" maxlength="120" value="{{ old('work_location', $account->work_location) }}" placeholder="Tên cửa hàng hoặc cơ sở">
            </div>
            <div>
                <label for="profile-extension" class="form-label">Số máy lẻ</label>
                <input class="form-control" id="profile-extension" name="work_extension" type="tel" inputmode="numeric" autocomplete="tel-extension" maxlength="6" pattern="[0-9]{2,6}" value="{{ old('work_extension', $account->work_extension) }}">
            </div>
        </fieldset>
        <div class="work-profile-actions"><button class="btn btn-shop" type="submit">Lưu hồ sơ</button></div>
    </form>
</div>
@include('account.password-panel')
@endsection
