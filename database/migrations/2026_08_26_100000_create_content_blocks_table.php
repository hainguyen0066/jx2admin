<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_blocks', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique()->comment('Tên định danh dùng để nhúng vào frontend, chỉ chứa a-z 0-9 _ -');
            $table->string('label', 150)->comment('Tên hiển thị trong admin');
            $table->longText('content')->nullable()->comment('Nội dung HTML tuỳ chỉnh');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_blocks');
    }
};
