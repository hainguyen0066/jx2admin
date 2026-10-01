<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Đánh dấu user đã CHẮC CHẮN có tài khoản trong game (register.php OK,
 * checkuser.php báo tồn tại, hoặc changepass1.php OK). NULL = chưa biết.
 * Không backfill cho user cũ — admin bấm "Check khoản Ingame" để xác định.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('game_synced_at')->nullable()->after('plain_password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('game_synced_at');
        });
    }
};
