<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Thêm cột lưu mật khẩu trước khi khoá vào bảng users
        Schema::table('users', function (Blueprint $table) {
            $table->string('pre_lock_plain_password', 64)->nullable()->after('plain_password')
                ->comment('Lưu mật khẩu trước khi khoá tài khoản để khôi phục khi mở khoá');
        });

        // 2. Tạo bảng lịch sử đổi mật khẩu
        Schema::create('user_password_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('action', 50)->comment('lock_random, unlock_restore, admin_change, user_change');
            $table->string('old_password', 64)->nullable();
            $table->string('new_password', 64)->nullable();
            $table->string('actor_type', 20)->default('system'); // admin | user | system
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name', 191)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->boolean('game_synced')->default(false);
            $table->text('game_response')->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_password_histories');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('pre_lock_plain_password');
        });
    }
};
