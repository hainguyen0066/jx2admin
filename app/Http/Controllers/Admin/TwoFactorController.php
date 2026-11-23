<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Setting;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/** Quản lý xác thực 2 lớp (TOTP 2FA) cho tài khoản quản trị & support. */
class TwoFactorController extends Controller
{
    public function show(Request $request): View
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $enabled = $admin->hasTwoFactorEnabled();

        $pendingSecret = null;
        $qrUri = null;
        $recoveryCodes = [];

        if ($enabled) {
            $decoded = $admin->two_factor_recovery_codes
                ? json_decode(Crypt::decryptString($admin->two_factor_recovery_codes), true)
                : [];
            $recoveryCodes = is_array($decoded) ? $decoded : [];
        } else {
            $pendingSecret = (string) $request->session()->get('admin_2fa_pending_secret', '');
            if ($pendingSecret === '') {
                $pendingSecret = Totp::generateSecret();
                $request->session()->put('admin_2fa_pending_secret', $pendingSecret);
            }
            $issuer = (string) (Setting::get('site_name') ?: config('app.name'));
            $qrUri = Totp::otpauthUri($issuer.' Admin', $admin->email, $pendingSecret);
        }

        return view('admin.two-factor.index', [
            'admin' => $admin,
            'enabled' => $enabled,
            'pendingSecret' => $pendingSecret,
            'qrUri' => $qrUri,
            'recoveryCodes' => $recoveryCodes,
        ]);
    }

    public function enable(Request $request): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $secret = (string) $request->session()->get('admin_2fa_pending_secret', '');

        if ($secret === '') {
            return back()->withErrors(['code' => 'Phiên tạo mã 2FA đã hết hạn, vui lòng thử lại.']);
        }

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'code' => ['required', 'string', 'max:12'],
        ], [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'code.required' => 'Vui lòng nhập mã 6 số từ ứng dụng.',
        ]);

        if (! Hash::check($data['current_password'], $admin->password)) {
            return back()->withErrors(['current_password' => 'Mật khẩu hiện tại không đúng.']);
        }

        if (! Totp::verify($secret, $data['code'])) {
            return back()->withErrors(['code' => 'Mã 6 số từ Google Authenticator không đúng.']);
        }

        $recoveryCodes = Totp::generateRecoveryCodes();
        $admin->forceFill([
            'two_factor_secret' => Crypt::encryptString($secret),
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode($recoveryCodes)),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $request->session()->forget('admin_2fa_pending_secret');

        return back()->with('status', 'Đã bật xác thực 2 lớp (2FA) cho tài khoản quản trị.');
    }

    public function regenerateRecovery(Request $request): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        if (! $admin->hasTwoFactorEnabled()) {
            return back();
        }

        $data = $request->validate([
            'current_password' => ['required', 'string'],
        ], [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
        ]);

        if (! Hash::check($data['current_password'], $admin->password)) {
            return back()->withErrors(['current_password' => 'Mật khẩu hiện tại không đúng.']);
        }

        $admin->forceFill([
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode(Totp::generateRecoveryCodes())),
        ])->save();

        return back()->with('status', 'Đã tạo lại bộ mã dự phòng mới.');
    }

    public function disable(Request $request): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'code' => ['required', 'string', 'max:32'],
        ], [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'code.required' => 'Vui lòng nhập mã 2FA hoặc mã dự phòng.',
        ]);

        if (! Hash::check($data['current_password'], $admin->password)) {
            return back()->withErrors(['current_password' => 'Mật khẩu hiện tại không đúng.']);
        }

        if ($admin->hasTwoFactorEnabled()) {
            $secret = Crypt::decryptString((string) $admin->two_factor_secret);
            $valid = Totp::verify($secret, $data['code']);

            if (! $valid) {
                $codes = $admin->two_factor_recovery_codes
                    ? json_decode(Crypt::decryptString($admin->two_factor_recovery_codes), true)
                    : [];
                $normalized = strtoupper(trim($data['code']));
                $valid = is_array($codes) && collect($codes)->contains(
                    fn ($c) => is_string($c) && hash_equals($c, $normalized)
                );
            }

            if (! $valid) {
                return back()->withErrors(['code' => 'Mã 2FA hoặc mã dự phòng không đúng.']);
            }
        }

        $admin->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return back()->with('status', 'Đã tắt xác thực 2 lớp (2FA).');
    }
}

