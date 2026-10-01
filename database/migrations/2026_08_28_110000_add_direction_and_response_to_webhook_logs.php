<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * VNPay yêu cầu merchant lưu log "các request từ VNPAY và ngược lại":
 *  - direction: incoming (VNPay gọi tới) | outgoing (mình gửi sang VNPay)
 *  - response_body: nguyên văn JSON mình trả về cho VNPay
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_webhook_logs', function (Blueprint $table) {
            $table->string('direction', 10)->default('incoming')->after('gateway');
            $table->text('response_body')->nullable()->after('payload');
        });
    }

    public function down(): void
    {
        Schema::table('payment_webhook_logs', function (Blueprint $table) {
            $table->dropColumn(['direction', 'response_body']);
        });
    }
};
