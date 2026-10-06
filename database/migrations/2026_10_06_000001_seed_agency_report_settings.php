<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Cấu hình gọi API báo cáo của cổng đại lý (volam-laravel-agency-v2):
 * GET {agency_report_base_url}/api/reports/v1/daily, Bearer agency_report_token.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        DB::table('settings')->insertOrIgnore([
            ['key' => 'agency_report_base_url', 'value' => 'https://agency.tinhtrongthienha.vn', 'group' => 'game', 'type' => 'text',     'created_at' => $now, 'updated_at' => $now],
            ['key' => 'agency_report_token',    'value' => '',                                   'group' => 'game', 'type' => 'password', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', ['agency_report_base_url', 'agency_report_token'])->delete();
    }
};
