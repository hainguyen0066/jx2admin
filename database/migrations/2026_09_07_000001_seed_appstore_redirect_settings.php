<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Trang chuyển hướng /app-store-download (kiểu AppsFlyer OneLink): cấu hình
 * 2 dạng link để redirect — link mở app trực tiếp (custom scheme/TestFlight)
 * và link web dự phòng khi không mở được app.
 *
 * Đồng thời trỏ lại "App Store (iOS)" (download_appstore) — icon menu trang
 * chủ — sang trang trung gian này thay vì thẳng ra store, để nó luôn dùng
 * được 2 link cấu hình bên dưới.
 */
return new class extends Migration
{
    private const KEYS = ['appstore_redirect_store_link', 'appstore_redirect_web_link'];

    public function up(): void
    {
        $now  = now();
        $rows = [];
        foreach (self::KEYS as $key) {
            $rows[] = ['key' => $key, 'value' => '', 'group' => 'download', 'type' => 'text', 'created_at' => $now, 'updated_at' => $now];
        }
        DB::table('settings')->insertOrIgnore($rows);

        DB::table('settings')
            ->where('key', 'download_appstore')
            ->update(['value' => 'https://tinhtrongthienha.vn/app-store-download', 'updated_at' => $now]);
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', self::KEYS)->delete();

        DB::table('settings')
            ->where('key', 'download_appstore')
            ->update(['value' => '', 'updated_at' => now()]);
    }
};
