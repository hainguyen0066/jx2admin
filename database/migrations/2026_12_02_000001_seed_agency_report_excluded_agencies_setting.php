<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $exists = DB::table('settings')->where('key', 'agency_report_excluded_agencies')->exists();
        if (! $exists) {
            DB::table('settings')->insert([
                'key' => 'agency_report_excluded_agencies',
                'value' => 'DL001, legends01, daly002, daly003, kentest',
                'group' => 'api',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('settings')->where('key', 'agency_report_excluded_agencies')->delete();
    }
};
