<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Nút "Nạp thẻ" chỉ được đổi bởi công tắc riêng (admin.settings.deposit). Lưu bất kỳ form
 * "Lưu cấu hình" nào (admin.settings.update, không chứa checkbox deposit_enabled) không được tắt nó.
 */
class DepositToggleSettingTest extends TestCase
{
    use RefreshDatabase;

    private function deposit(): ?string
    {
        return DB::table('settings')->where('key', 'deposit_enabled')->value('value');
    }

    public function test_saving_other_settings_keeps_the_deposit_switch_and_the_switch_still_works(): void
    {
        $admin = Admin::query()->create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret-password']);
        Setting::set('deposit_enabled', '1');
        Setting::set('site_name', 'Cũ');

        // "Lưu cấu hình" of the general tab: no deposit_enabled field in this form.
        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update'), ['settings' => ['site_name' => 'Tình Trong Thiên Hạ'], '_tab' => 'chung'])
            ->assertRedirect(route('admin.settings.edit'));

        $this->assertSame('Tình Trong Thiên Hạ', DB::table('settings')->where('key', 'site_name')->value('value'));
        $this->assertSame('1', $this->deposit(), 'saving other settings must not switch deposit off');

        // A crafted deposit_enabled in the general form is ignored too: only the dedicated switch changes it.
        $this->actingAs($admin, 'admin')->put(route('admin.settings.update'), ['settings' => ['deposit_enabled' => '0']]);
        $this->assertSame('1', $this->deposit());

        // The dedicated switch: unchecked => off, checked => on.
        $this->actingAs($admin, 'admin')->post(route('admin.settings.deposit'))->assertRedirect(route('admin.settings.edit'));
        $this->assertSame('0', $this->deposit());

        $this->actingAs($admin, 'admin')->post(route('admin.settings.deposit'), ['deposit_enabled' => '1']);
        $this->assertSame('1', $this->deposit());

        // Off stays off after saving other settings as well.
        $this->actingAs($admin, 'admin')->post(route('admin.settings.deposit'));
        $this->actingAs($admin, 'admin')->put(route('admin.settings.update'), ['settings' => ['site_name' => 'Khác']]);
        $this->assertSame('0', $this->deposit());
    }
}
