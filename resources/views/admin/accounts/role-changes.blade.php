@extends('layout')
@section('title', 'Nhật ký phân quyền · An Tâm')
@section('content')
<a class="back-link" href="{{ route('admin.accounts.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Quản lý tài khoản</a>
<div class="workspace-title"><h1>Nhật ký phân quyền</h1></div>

<div class="table-responsive table-panel">
    <table class="table align-middle mb-0">
        <thead>
            <tr><th scope="col">Thời điểm</th><th scope="col">Người thực hiện</th><th scope="col">Tài khoản</th><th scope="col">Vai trò trước</th><th scope="col">Vai trò mới</th></tr>
        </thead>
        <tbody>
            @forelse ($changes as $change)
                <tr>
                    <td class="text-nowrap"><time datetime="{{ $change->created_at->toAtomString() }}">{{ $change->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</time></td>
                    <td>{{ $change->actor_name }}<small class="d-block text-secondary text-break">{{ $change->actor_email }}</small></td>
                    <td>{{ $change->account_name }}<small class="d-block text-secondary text-break">{{ $change->account_email }}</small></td>
                    <td>{{ \App\Enums\Role::tryFrom($change->previous_role)?->label() ?? $change->previous_role }}</td>
                    <td><strong>{{ \App\Enums\Role::tryFrom($change->new_role)?->label() ?? $change->new_role }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-secondary">Chưa có lượt đổi vai trò nào được ghi nhận.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($changes->hasPages())
    <div class="mt-3">{{ $changes->links('pagination::bootstrap-5') }}</div>
@endif
@endsection
