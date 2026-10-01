<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Seed setting "community_links": danh sách link của menu "Cộng đồng" (dropdown ở menu top
 * frontend). Mỗi dòng "Tên hiển thị | https://link". Giá trị ban đầu lấy từ Fanpage và
 * Zalo OA đang cấu hình để menu không trống sau khi deploy.
 */
return new class extends Migration
{
    private const KEY = 'community_links';

    public function up(): void
    {
        $lines = [];
        $fanpage = trim((string) DB::table('settings')->where('key', 'social_fanpage')->value('value'));
        $zalo = trim((string) DB::table('settings')->where('key', 'social_zalo')->value('value'));

        if ($fanpage !== '') {
            $lines[] = 'Fanpage | ' . $fanpage;
        }
        if ($zalo !== '') {
            $lines[] = 'Nhóm Zalo | ' . $zalo;
        }

        $now = now();
        DB::table('settings')->insertOrIgnore([
            'key' => self::KEY,
            'value' => implode("\n", $lines),
            'group' => 'social',
            'type' => 'textarea',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('settings')->where('key', self::KEY)->delete();
    }
};
