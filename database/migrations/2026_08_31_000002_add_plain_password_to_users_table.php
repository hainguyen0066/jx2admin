<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lưu mật khẩu dạng rõ của người chơi (theo yêu cầu vận hành) để admin có thể
 * xem và tạo lại tài khoản game về sau (API game cần mật khẩu rõ, không có
 * cách nào lấy lại từ cột password đã bcrypt).
 *
 * Được ghi ở: đăng ký frontend, admin tạo user, mọi luồng đổi/đặt lại mật khẩu.
 * User cũ đăng ký trước migration này sẽ có giá trị NULL cho tới lần đổi mật khẩu kế tiếp.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('plain_password', 64)->nullable()->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('plain_password');
        });
    }
};
