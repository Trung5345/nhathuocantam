@extends('layout')
@section('title', 'Quản lý tài khoản · An Tâm')
@section('content')
<div class="workspace-title">
    <h1>Quản lý tài khoản</h1>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-shop" href="{{ route('admin.accounts.role-changes') }}"><i class="bi bi-clock-history" aria-hidden="true"></i> Nhật ký phân quyền</a>
        <a class="btn btn-shop" href="{{ route('admin.accounts.create') }}">Tạo tài khoản</a>
    </div>
</div>
<form class="admin-search"><input class="form-control" type="search" name="q" value="{{ $term }}" placeholder="Tên hoặc email" aria-label="Tìm tài khoản"><select class="form-select" name="role" aria-label="Lọc vai trò"><option value="">Tất cả vai trò</option>
    @foreach ($roles as $role)<option value="{{ $role->value }}" @selected($roleFilter === $role)>{{ $role->label() }}</option>@endforeach
</select><button class="btn btn-outline-shop">Lọc</button></form>
<div class="table-responsive table-panel">
    <table class="table align-middle mb-0">
        <thead><tr><th>Họ tên</th><th>Email</th><th>Vai trò</th><th>Hồ sơ</th><th>Phân quyền</th></tr></thead>
        <tbody>
            @foreach ($accounts as $account)
                <tr>
                    <td>{{ $account->name }}</td><td>{{ $account->email }}</td><td>{{ $account->roleLabel() }}</td>
                    <td>
                        @if ($account->workProfilePrefix())
                            @include('partials.record-actions', [
                                'editUrl' => route('admin.accounts.profile.edit', $account),
                                'recordName' => 'hồ sơ '.$account->name,
                            ])
                        @else
                            —
                        @endif
                    </td>
                    <td>
                        @can('changeRole', $account)
                            <form class="table-actions" method="post" action="{{ route('admin.accounts.update', $account) }}">
                                @csrf @method('PATCH')
                                <select name="role" class="form-select" aria-label="Vai trò của {{ $account->name }}" required>
                                    @foreach ($roles as $role)
                                        <option value="{{ $role->value }}" @selected($account->role === $role->value)>{{ $role->label() }}</option>
                                    @endforeach
                                </select>
                                <button class="btn btn-outline-shop" type="submit">Lưu</button>
                            </form>
                        @else
                            Tài khoản đang dùng
                        @endcan
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $accounts->links('pagination::bootstrap-5') }}</div>
@endsection
