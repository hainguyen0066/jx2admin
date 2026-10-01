<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        DB::table('settings')->insertOrIgnore([
            ['key' => 'game_api_base_url', 'value' => 'http://api.tinhtrongthienha.vn/v2', 'group' => 'game', 'type' => 'text',     'created_at' => $now, 'updated_at' => $now],
            ['key' => 'game_api_key',      'value' => '',                                   'group' => 'game', 'type' => 'password', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', ['game_api_base_url', 'game_api_key'])->delete();
    }
};
