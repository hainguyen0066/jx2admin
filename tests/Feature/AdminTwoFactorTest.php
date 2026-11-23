<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class AdminTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_enable_challenge_use_recovery_code_and_disable_2fa(): void
    {
        $admin = Admin::query()->create([
            'name' => 'Test Admin',
            'email' => 'admin2fa@example.test',
            'password' => 'SecretPass123',
            'role' => 'admin',
        ]);

        // 1. Without 2FA, login goes directly to /admin.
        $this->post('/admin/login', ['email' => 'admin2fa@example.test', 'password' => 'SecretPass123'])
            ->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin, 'admin');

        // 2. Visit 2FA settings and enable with valid TOTP code.
        $this->get('/admin/2fa-settings')->assertOk()->assertSee('Đang tắt');
        $pendingSecret = session('admin_2fa_pending_secret');
        $this->assertNotEmpty($pendingSecret);

        $code = Totp::codeAt($pendingSecret, intdiv(time(), 30));
        $this->post('/admin/2fa-settings/enable', [
            'current_password' => 'SecretPass123',
            'code' => $code,
        ])->assertRedirect();

        $admin->refresh();
        $this->assertTrue($admin->hasTwoFactorEnabled());

        // 3. Log out and log in again -> redirected to 2FA challenge, not yet authenticated as admin.
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->post('/admin/login', ['email' => 'admin2fa@example.test', 'password' => 'SecretPass123'])
            ->assertRedirect('/admin/2fa');
        $this->assertGuest('admin');

        // Wrong code fails.
        $this->post('/admin/2fa', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest('admin');

        // Recovery code works once and logs in.
        $recoveryCodes = json_decode(Crypt::decryptString($admin->two_factor_recovery_codes), true);
        $firstRecovery = $recoveryCodes[0];

        $this->post('/admin/2fa', ['code' => $firstRecovery])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin, 'admin');

        $admin->refresh();
        $remaining = json_decode(Crypt::decryptString($admin->two_factor_recovery_codes), true);
        $this->assertCount(7, $remaining);
        $this->assertNotContains($firstRecovery, $remaining);

        // 4. Disable 2FA with valid TOTP code.
        $secret = Crypt::decryptString($admin->two_factor_secret);
        $disableCode = Totp::codeAt($secret, intdiv(time(), 30));
        $this->post('/admin/2fa-settings/disable', [
            'current_password' => 'SecretPass123',
            'code' => $disableCode,
        ])->assertRedirect();

        $admin->refresh();
        $this->assertFalse($admin->hasTwoFactorEnabled());
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        Admin::query()->create([
            'name' => 'Rate Limit Admin',
            'email' => 'ratelimit@example.test',
            'password' => 'SecretPass123',
            'role' => 'admin',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', [
                'email' => 'ratelimit@example.test',
                'password' => 'WrongPassword',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->post('/admin/login', [
            'email' => 'ratelimit@example.test',
            'password' => 'SecretPass123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest('admin');
    }
}

