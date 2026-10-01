<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SettingController::update() chỉ lưu những key đã tồn tại trong bảng settings,
 * nên key mới phải được seed sẵn ở đây thì form admin mới ghi được.
 *
 * Để trống = không giới hạn IP (chấp nhận mọi nguồn gọi IPN).
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('settings')->insertOrIgnore([
            [
                'key' => 'vnpay_ipn_whitelist',
                'value' => '',
                'group' => 'payment',
                'type' => 'textarea',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        DB::table('settings')->where('key', 'vnpay_ipn_whitelist')->delete();
    }
};
