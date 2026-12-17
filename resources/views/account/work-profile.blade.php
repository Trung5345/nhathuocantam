@extends('layout')
@php($heading = ($editing ?? false) ? 'Sửa hồ sơ làm việc' : 'Hồ sơ cá nhân'))
@section('title', $heading.' · An Tâm')
@section('content')
<div class="workspace-title">
    <div>
        <h1>{{ $heading }}</h1>
        @unless($editing ?? false)<p>Liên hệ quản trị viên nếu cần cập nhật hồ sơ.</p>@endunless
    </div>
    @if ($editing ?? false)
        <a class="btn btn-outline-shop" href="{{ route('admin.accounts.index') }}">Về quản lý tài khoản</a>
    @endif
</div>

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

    @if ($editing ?? false)
    <form action="{{ route('admin.accounts.profile.update', $account) }}" method="post" class="workspace-panel work-profile-card work-profile-form">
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
    @else
        <div class="workspace-panel work-profile-card work-profile-form">
            <section aria-labelledby="work-contact-heading">
                <h2 id="work-contact-heading" class="h6 fw-bold">Thông tin liên hệ</h2>
                <dl class="work-profile-details work-profile-fields">
                    <div><dt>Họ và tên</dt><dd>{{ $account->name }}</dd></div>
                    <div><dt>Số điện thoại</dt><dd>{{ $account->phone ?: 'Chưa cập nhật' }}</dd></div>
                </dl>
            </section>
            <section aria-labelledby="work-details-heading">
                <h2 id="work-details-heading" class="h6 fw-bold">Thông tin công việc</h2>
                <dl class="work-profile-details work-profile-fields">
                    <div><dt>Bộ phận</dt><dd>{{ $account->department ?: 'Chưa cập nhật' }}</dd></div>
                    <div><dt>Nơi làm việc</dt><dd>{{ $account->work_location ?: 'Chưa cập nhật' }}</dd></div>
                    <div><dt>Số máy lẻ</dt><dd>{{ $account->work_extension ?: 'Chưa cập nhật' }}</dd></div>
                </dl>
            </section>
        </div>
    @endif
</div>
@endsection
