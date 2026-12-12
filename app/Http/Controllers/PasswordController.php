<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class PasswordController extends Controller
{
    public function sendLink(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        Password::sendResetLink($data);

        return back()->with('success', 'Nếu email thuộc một tài khoản, bạn sẽ nhận được liên kết đặt lại mật khẩu.');
    }

    public function showReset(Request $request, string $token)
    {
        $email = $request->query('email');

        return response()->view('auth.reset-password', [
            'token' => $token,
            'email' => is_string($email) ? Str::limit($email, 255, '') : '',
        ])->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'token' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', 'max:72', PasswordRule::min(8)],
        ]);

        $status = Password::reset($data, function (User $user, string $password) {
            $this->savePassword($user, $password);
            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.']);
        }

        return redirect()->route('login')->with('success', 'Đã đặt lại mật khẩu. Bạn có thể đăng nhập bằng mật khẩu mới.');
    }

    public function change(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', 'max:72', PasswordRule::min(8)],
        ]);

        $user = $request->user();
        $this->savePassword($user, $data['password']);
        Password::deleteToken($user);
        $request->session()->regenerate();

        return redirect()->route('profile.show')->with('success', 'Đã đổi mật khẩu.');
    }

    private function savePassword(User $user, string $password): void
    {
        $user->forceFill(['password' => Hash::make($password)])->setRememberToken(Str::random(60));
        $user->save();
    }
}
