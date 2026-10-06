<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Mã game của website này bên cổng đại lý — để cột "KPoint đã nạp" ở trang
 * Người dùng tra KPoint đại lý đã nạp vào TK game (POST /api/reports/v1/accounts).
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        DB::table('settings')->insertOrIgnore([
            ['key' => 'agency_report_game_code', 'value' => 'TTTH', 'group' => 'game', 'type' => 'text', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        DB::table('settings')->where('key', 'agency_report_game_code')->delete();
    }
};
