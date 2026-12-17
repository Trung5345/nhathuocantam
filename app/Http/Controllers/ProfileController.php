<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $account = $request->user();
        $prefix = $account->workProfilePrefix();

        return view($prefix ? 'account.work-profile' : 'account.profile', compact('account', 'prefix'));
    }

    public function update(Request $request)
    {
        $account = $request->user();
        $account->forceFill($request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'regex:/^0[0-9]{9}$/'],
        ]))->save();

        return back()->with('success', 'Đã cập nhật hồ sơ.');
    }
}
