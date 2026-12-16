<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class AuthController extends Controller
{
    private const REGISTRATION = 'pending_registration';

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages(['email' => 'Email hoặc mật khẩu không đúng.']);
        }

        $request->session()->regenerate();

        return $this->afterAuthentication($request);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'max:72'],
            'password_confirmation' => ['required', 'same:password'],
        ], [
            'name.required' => 'Vui lòng nhập họ và tên.',
            'password_confirmation.required' => 'Vui lòng nhập lại mật khẩu.',
            'password_confirmation.same' => 'Mật khẩu nhập lại chưa khớp.',
        ]);

        $account = collect($data)->only('name', 'email', 'password')->all();
        $account['password'] = Hash::make($account['password']);

        if (! config('mail.verify_registration')) {
            return $this->createAccount($request, $account);
        }

        $request->session()->forget(self::REGISTRATION);
        $request->session()->regenerate();
        $this->sendRegistrationCode($request, [
            'account' => $account,
            'expires_at' => now()->addMinutes(30)->timestamp,
        ]);

        return redirect()->route('register.verify');
    }

    public function showVerification(Request $request)
    {
        $pending = $this->pendingRegistration($request);

        return $pending
            ? view('auth.verify-registration', ['email' => $pending['account']['email']])
            : redirect()->route('register');
    }

    public function verifyRegistration(Request $request)
    {
        $pending = $this->pendingRegistration($request);
        if (! $pending) {
            return redirect()->route('register')->withErrors(['email' => 'Phiên xác nhận đã hết hạn. Vui lòng đăng ký lại.']);
        }

        $data = $request->validate(['code' => ['required', 'regex:/^[0-9]{6}$/D']], [
            'code.required' => 'Vui lòng nhập mã xác nhận trong email.',
            'code.regex' => 'Mã xác nhận phải gồm đúng 6 chữ số.',
        ]);
        if (now()->timestamp >= $pending['code_expires_at'] || $pending['attempts'] >= 5) {
            return back()->withErrors(['code' => 'Mã đã hết hiệu lực. Vui lòng yêu cầu mã mới.']);
        }
        if (! Hash::check($data['code'], $pending['code_hash'])) {
            $pending['attempts']++;
            $request->session()->put(self::REGISTRATION, $pending);

            return back()->withErrors(['code' => $pending['attempts'] >= 5
                ? 'Bạn đã nhập sai 5 lần. Vui lòng yêu cầu mã mới.'
                : 'Mã xác nhận không đúng. Hãy kiểm tra lại email.']);
        }

        return $this->createAccount($request, $pending['account'], verified: true);
    }

    public function resendRegistrationCode(Request $request)
    {
        $pending = $this->pendingRegistration($request);
        if (! $pending) {
            return redirect()->route('register')->withErrors(['email' => 'Phiên xác nhận đã hết hạn. Vui lòng đăng ký lại.']);
        }
        if (now()->timestamp - $pending['sent_at'] < 60) {
            return back()->withErrors(['code' => 'Vui lòng chờ ít nhất 60 giây trước khi gửi lại mã.']);
        }

        $this->sendRegistrationCode($request, $pending);

        return back()->with('success', 'Đã gửi mã xác nhận mới.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function pendingRegistration(Request $request): ?array
    {
        $pending = $request->session()->get(self::REGISTRATION);

        if (! config('mail.verify_registration') || ! $pending || now()->timestamp >= $pending['expires_at']) {
            $request->session()->forget(self::REGISTRATION);

            return null;
        }

        return $pending;
    }

    private function sendRegistrationCode(Request $request, array $pending): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        try {
            Mail::raw("Mã xác nhận đăng ký Nhà thuốc An Tâm của bạn là {$code}. Mã có hiệu lực trong 10 phút.", function ($message) use ($pending) {
                $message->to($pending['account']['email'])->subject('Mã xác nhận đăng ký Nhà thuốc An Tâm');
            });
        } catch (TransportExceptionInterface $error) {
            report($error);
            $field = $request->routeIs('register.resend') ? 'code' : 'email';

            throw ValidationException::withMessages([$field => 'Chưa gửi được mã xác nhận. Vui lòng thử lại sau.']);
        }

        $pending['sent_at'] = now()->timestamp;
        $pending['code_expires_at'] = now()->addMinutes(10)->timestamp;
        $pending['code_hash'] = Hash::make($code);
        $pending['attempts'] = 0;
        $request->session()->put(self::REGISTRATION, $pending);
    }

    private function createAccount(Request $request, array $account, bool $verified = false)
    {
        $user = new User($account);
        if ($verified) {
            $user->email_verified_at = now();
        }

        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            $request->session()->forget(self::REGISTRATION);

            return redirect()->route('register')->withErrors(['email' => 'Email này đã được đăng ký.'])->withInput(['email' => $account['email']]);
        }

        $request->session()->forget(self::REGISTRATION);
        Auth::login($user);
        $request->session()->regenerate();

        return $this->afterAuthentication($request);
    }

    private function afterAuthentication(Request $request)
    {
        $destination = $request->session()->pull('url.intended');
        if ($request->user()->role === Role::User->value
            && in_array($destination, array_map(fn ($route) => route($route), ['checkout', 'consultations.index', 'consultations.create', 'orders.index']), true)) {
            return redirect()->to($destination);
        }

        return redirect()->route($request->user()->dashboardRoute());
    }
}
