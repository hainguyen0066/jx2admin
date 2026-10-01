<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Admin > Cấu hình > Chia sẻ MXH: tiêu đề/mô tả/ảnh/App ID dùng cho thẻ Open Graph của website.
 */
class SocialShareSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_share_settings_tab_renders_and_saves_with_validation(): void
    {
        $admin = Admin::query()->create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret-password']);
        Setting::set('site_name', 'Tình Trong Thiên Hạ');

        $page = $this->actingAs($admin, 'admin')->get(route('admin.settings.edit'))->assertOk();
        $page->assertSee('Chia sẻ MXH')->assertSee('id="tab-share"', false)->assertSee('Xem trước trên Facebook')->assertSee('1200 × 630');

        $this->actingAs($admin, 'admin')->put(route('admin.settings.update'), ['_tab' => 'share', 'settings' => [
            'share_title' => 'Tình Trong Thiên Hạ Mobile',
            'share_description' => 'Game kiếm hiệp chính thức tại Việt Nam.',
            'share_image' => 'https://cdn.example.test/share.jpg',
            'fb_app_id' => '1234567890123',
        ]])->assertRedirect(route('admin.settings.edit'))->assertSessionHasNoErrors();

        $saved = DB::table('settings')->whereIn('key', ['share_title', 'share_description', 'share_image', 'fb_app_id'])->pluck('value', 'key')->all();
        $this->assertSame([
            'fb_app_id' => '1234567890123',
            'share_description' => 'Game kiếm hiệp chính thức tại Việt Nam.',
            'share_image' => 'https://cdn.example.test/share.jpg',
            'share_title' => 'Tình Trong Thiên Hạ Mobile',
        ], collect($saved)->sortKeys()->all());

        // Invalid values are rejected and nothing is overwritten.
        $this->actingAs($admin, 'admin')->put(route('admin.settings.update'), ['settings' => [
            'share_image' => 'javascript:alert(1)',
            'fb_app_id' => 'abc',
            'share_title' => str_repeat('x', 101),
        ]])->assertSessionHasErrors(['settings.share_image', 'settings.fb_app_id', 'settings.share_title']);
        $this->assertSame('https://cdn.example.test/share.jpg', DB::table('settings')->where('key', 'share_image')->value('value'));
    }
}
