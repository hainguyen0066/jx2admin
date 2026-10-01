<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_webhook_logs', function (Blueprint $table) {
            $table->id();
            $table->string('gateway', 20);                    // vnpay | vnptpay
            $table->string('event', 20);                      // ipn | return
            $table->string('transaction_id', 100)->nullable()->index();
            $table->unsignedBigInteger('deposit_id')->nullable()->index();
            $table->boolean('signature_valid')->default(false);
            $table->string('response_code', 10)->nullable();  // RspCode trả về cho gateway
            $table->string('message')->nullable();            // mô tả kết quả xử lý
            $table->longText('payload')->nullable();          // toàn bộ params (JSON)
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhook_logs');
    }
};
