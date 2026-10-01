<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Seed 4 setting link tải game cho cụm icon menu top trang chủ frontend:
 * App Store / Google Play / APK / Giả lập. Để trống => frontend hiện popup
 * "Đang cập nhật" thay vì redirect.
 */
return new class extends Migration
{
    private const KEYS = ['download_appstore', 'download_ggplay', 'download_apk', 'download_emulator'];

    public function up(): void
    {
        $now  = now();
        $rows = [];
        foreach (self::KEYS as $key) {
            $rows[] = ['key' => $key, 'value' => '', 'group' => 'download', 'type' => 'text', 'created_at' => $now, 'updated_at' => $now];
        }
        DB::table('settings')->insertOrIgnore($rows);
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', self::KEYS)->delete();
    }
};
