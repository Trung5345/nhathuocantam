<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    private const WORK_PROFILE_PREFIXES = [
        Role::Staff->value => 'NV',
        Role::Pharmacist->value => 'DS',
    ];

    public function show(Request $request)
    {
        $account = $request->user();
        $prefix = self::WORK_PROFILE_PREFIXES[$account->role] ?? null;

        return view($prefix ? 'account.work-profile' : 'account.profile', compact('account', 'prefix'));
    }

    public function update(Request $request)
    {
        $account = $request->user();
        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'regex:/^0[0-9]{9}$/'],
        ];
        if (isset(self::WORK_PROFILE_PREFIXES[$account->role])) {
            $rules += [
                'department' => ['nullable', 'string', 'max:100'],
                'work_location' => ['nullable', 'string', 'max:120'],
                'work_extension' => ['nullable', 'regex:/^[0-9]{2,6}$/'],
            ];
        }
        $account->forceFill($request->validate($rules, [
            'work_extension.regex' => 'Máy lẻ phải gồm từ 2 đến 6 chữ số.',
        ]))->save();

        return back()->with('success', 'Đã cập nhật hồ sơ.');
    }
}
