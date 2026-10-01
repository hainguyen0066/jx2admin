<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Form đăng ký không thu thập email nữa → cột users.email cho phép NULL,
 * user tự bổ sung sau trong trang hồ sơ (/tai-khoan/thong-tin).
 * Unique index giữ nguyên — MySQL cho phép nhiều NULL trong unique index.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Không ép NOT NULL trở lại được nếu đã có dòng email NULL — điền giữ chỗ trước.
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable(false)->change();
        });
    }
};
