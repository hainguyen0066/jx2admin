<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Cấu hình ảnh/tiêu đề/mô tả khi chia sẻ link website lên Facebook, Zalo, Messenger...
 * (thẻ Open Graph + Twitter Card do layouts/frontend.blade.php của volam-laravel xuất ra).
 * Trống => website dùng site_name / site_description và logo mặc định.
 */
return new class extends Migration
{
    private const KEYS = ['share_title', 'share_description', 'share_image', 'fb_app_id'];

    public function up(): void
    {
        $now = now();
        $rows = [];
        foreach (self::KEYS as $key) {
            $rows[] = ['key' => $key, 'value' => '', 'group' => 'social', 'type' => 'text', 'created_at' => $now, 'updated_at' => $now];
        }
        DB::table('settings')->insertOrIgnore($rows);
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', self::KEYS)->delete();
    }
};
