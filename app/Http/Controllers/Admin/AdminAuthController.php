<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không đúng định dạng.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        $email = Str::lower($credentials['email']);
        $key = 'admin-login:'.sha1($email.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors([
                'email' => 'Đăng nhập sai quá nhiều lần, vui lòng thử lại sau 15 phút.',
            ])->onlyInput('email');
        }

        $admin = Admin::query()->where('email', $email)->first();

        if (! $admin || ! Hash::check($credentials['password'], $admin->password)) {
            RateLimiter::hit($key, 900);

            return back()->withErrors([
                'email' => 'Email hoặc mật khẩu không đúng.',
            ])->onlyInput('email');
        }

        RateLimiter::clear($key);
        $remember = $request->boolean('remember');

        if ($admin->hasTwoFactorEnabled()) {
            $request->session()->regenerate();
            $request->session()->put([
                'admin_2fa_id' => $admin->getKey(),
                'admin_2fa_remember' => $remember,
                'admin_2fa_expires_at' => now()->addMinutes(5)->timestamp,
            ]);

            return redirect()->route('admin.two-factor.challenge');
        }

        return $this->completeLogin($request, $admin, $remember);
    }

    public function challenge(Request $request): View|RedirectResponse
    {
        if (! $this->pendingAdmin($request)) {
            return redirect()->route('admin.login');
        }

        return view('admin.auth.two-factor-challenge');
    }

    public function verify(Request $request): RedirectResponse
    {
        $admin = $this->pendingAdmin($request);

        if (! $admin) {
            return redirect()->route('admin.login')->withErrors([
                'email' => 'Phiên xác thực 2FA đã hết hạn, vui lòng đăng nhập lại.',
            ]);
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'max:32'],
        ], [
            'code.required' => 'Vui lòng nhập mã xác thực 2FA.',
        ]);

        $key = 'admin-2fa:'.sha1($admin->getKey().'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors([
                'code' => 'Nhập sai mã 2FA quá nhiều lần, vui lòng thử lại sau 15 phút.',
            ]);
        }

        $code = trim($data['code']);
        $secret = Crypt::decryptString((string) $admin->two_factor_secret);
        $valid = Totp::verify($secret, $code);

        if (! $valid && $this->consumeRecoveryCode($admin, $code)) {
            $valid = true;
        }

        if (! $valid) {
            RateLimiter::hit($key, 900);

            return back()->withErrors([
                'code' => 'Mã 2FA hoặc mã dự phòng không đúng.',
            ]);
        }

        RateLimiter::clear($key);
        $remember = (bool) $request->session()->pull('admin_2fa_remember', false);
        $request->session()->forget(['admin_2fa_id', 'admin_2fa_expires_at']);

        return $this->completeLogin($request, $admin, $remember);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    private function completeLogin(Request $request, Admin $admin, bool $remember): RedirectResponse
    {
        Auth::guard('admin')->login($admin, $remember);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    private function pendingAdmin(Request $request): ?Admin
    {
        $id = $request->session()->get('admin_2fa_id');
        $expiresAt = (int) $request->session()->get('admin_2fa_expires_at', 0);

        if (! $id || $expiresAt < now()->timestamp) {
            $request->session()->forget(['admin_2fa_id', 'admin_2fa_remember', 'admin_2fa_expires_at']);

            return null;
        }

        return Admin::query()->find($id);
    }

    private function consumeRecoveryCode(Admin $admin, string $input): bool
    {
        if (! $admin->two_factor_recovery_codes) {
            return false;
        }

        $codes = json_decode(Crypt::decryptString($admin->two_factor_recovery_codes), true);
        if (! is_array($codes)) {
            return false;
        }

        $normalized = strtoupper(trim($input));
        $remaining = [];
        $matched = false;

        foreach ($codes as $stored) {
            if (! $matched && is_string($stored) && hash_equals($stored, $normalized)) {
                $matched = true;

                continue;
            }
            $remaining[] = $stored;
        }

        if ($matched) {
            $admin->forceFill([
                'two_factor_recovery_codes' => Crypt::encryptString(json_encode($remaining)),
            ])->save();
        }

        return $matched;
    }
}
