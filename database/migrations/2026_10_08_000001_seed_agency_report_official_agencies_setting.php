<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Cấu hình danh sách mã đại lý chính thức được tính vào Báo cáo doanh thu.
 * Loại trừ các tài khoản đại lý thử nghiệm (test).
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        DB::table('settings')->insertOrIgnore([
            [
                'key' => 'agency_report_official_agencies',
                'value' => 'CTV_NguyenCongNgoc, CTV_VoVanNhu, CTV-TranNhatThanh',
                'group' => 'game',
                'type' => 'text',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        DB::table('settings')->where('key', 'agency_report_official_agencies')->delete();
    }
};
