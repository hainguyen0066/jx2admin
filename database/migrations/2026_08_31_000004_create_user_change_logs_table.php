<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lịch sử thay đổi thông tin user: MỖI LẦN LƯU = 1 DÒNG.
 *  - action  : tóm tắt việc đã làm ("Thay đổi mật khẩu", "Cập nhật số điện thoại, địa chỉ"...)
 *  - changed_fields : JSON {field: [old, new]} — chi tiết, chỉ admin xem (mật khẩu không lưu giá trị)
 *  - actor_* : ai thực hiện (user | admin | system), ip + user_agent của request.
 * Ghi bởi App\Observers\UserObserver.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_change_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('action', 191);
            $table->json('changed_fields')->nullable();
            $table->string('actor_type', 20)->default('system'); // user | admin | system
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name', 191)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_change_logs');
    }
};
