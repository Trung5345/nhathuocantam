<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Consultation;
use App\Models\AccountRoleChange;
use App\Models\User;
use App\Services\WebNotifications;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AdminAccountController extends Controller
{
    public function __construct(private WebNotifications $notifications) {}

    public function index(Request $request)
    {
        $term = $request->string('q')->limit(100, '')->trim()->toString();
        $roleFilter = Role::tryFrom($request->string('role')->toString());

        return view('admin.accounts.index', [
            'accounts' => User::when($roleFilter, fn ($query) => $query->where('role', $roleFilter->value))
                ->when($term !== '', fn ($query) => $query->where(fn ($matches) => $matches
                    ->whereLike('name', '%'.$term.'%')->orWhereLike('email', '%'.$term.'%')))
                ->latest('id')->paginate(12)->withQueryString(),
            'roles' => Role::cases(),
            'term' => $term, 'roleFilter' => $roleFilter,
        ]);
    }

    public function create()
    {
        return view('admin.accounts.create');
    }

    public function roleChanges()
    {
        return view('admin.accounts.role-changes', [
            'changes' => AccountRoleChange::latest('id')->paginate(15),
        ]);
    }

    public function editWorkProfile(User $account)
    {
        $prefix = $account->workProfilePrefix();
        abort_unless($prefix, 403);

        return view('account.work-profile', ['account' => $account, 'prefix' => $prefix, 'editing' => true]);
    }

    public function updateWorkProfile(Request $request, User $account)
    {
        DB::transaction(function () use ($request, $account) {
            $target = User::lockForUpdate()->findOrFail($account->id);
            abort_unless($target->workProfilePrefix(), 403);

            $target->forceFill($request->validate([
                'name' => ['required', 'string', 'max:100'],
                'phone' => ['nullable', 'regex:/^0[0-9]{9}$/'],
                'department' => ['nullable', 'string', 'max:100'],
                'work_location' => ['nullable', 'string', 'max:120'],
                'work_extension' => ['nullable', 'regex:/^[0-9]{2,6}$/'],
            ], [
                'work_extension.regex' => 'Máy lẻ phải gồm từ 2 đến 6 chữ số.',
            ]))->save();
        }, 3);

        return back()->with('success', 'Đã cập nhật hồ sơ.');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', 'max:72', Password::min(8)],
            'role' => ['required', Rule::in([Role::Staff->value, Role::Pharmacist->value])],
        ]);

        $account = new User(Arr::only($data, ['name', 'email', 'password']));
        $account->role = $data['role'];
        $account->save();

        return redirect()->route('admin.accounts.index')->with('success', 'Đã tạo tài khoản.');
    }

    public function update(Request $request, User $account)
    {
        Gate::authorize('changeRole', $account);
        $data = $request->validate(['role' => ['required', Rule::enum(Role::class)]]);

        $changed = DB::transaction(function () use ($request, $account, $data) {
            $actorId = $request->user()->id;
            $users = User::whereKey([$actorId, $account->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $actor = $users->get($actorId);
            $target = $users->get($account->id);
            Gate::forUser($actor)->authorize('changeRole', $target);
            if ($target->role === $data['role']) {
                return false;
            }

            $previousRole = $target->role;
            $target->forceFill(['role' => $data['role']])->save();
            if ($previousRole === Role::Pharmacist->value) {
                Consultation::releaseAssignments($target->id, $actorId, 'Tài khoản được chuyển sang '.$target->roleLabel().'.');
            }
            AccountRoleChange::create([
                'actor_id' => $actor->id,
                'actor_name' => $actor->name,
                'actor_email' => $actor->email,
                'account_id' => $target->id,
                'account_name' => $target->name,
                'account_email' => $target->email,
                'previous_role' => $previousRole,
                'new_role' => $target->role,
            ]);
            $this->notifications->send([$target->id], 'Vai trò tài khoản đã thay đổi',
                'Vai trò hiện tại của bạn là '.$target->roleLabel().'.', route('profile.show', absolute: false));
            $this->notifications->send(array_diff($this->notifications->forRole(Role::Admin), [$target->id]), 'Đã cập nhật phân quyền',
                'Tài khoản #'.$target->id.' đã được cấp vai trò '.$target->roleLabel().'.',
                route('admin.accounts.role-changes', absolute: false));

            return true;
        }, 3);

        return back()->with('success', $changed ? 'Đã cập nhật vai trò.' : 'Tài khoản đang dùng vai trò đã chọn.');
    }
}
