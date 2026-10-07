<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * deposits.processed_by và posts.author_id lưu ID của ADMIN (bảng admins, guard
 * "admin"), nhưng migration gốc tạo khoá ngoại trỏ sang bảng users. Chỉ chạy
 * được khi tình cờ có user trùng id với admin; còn lại nạp tay / tạo bài viết
 * lỗi 1452 "deposits_processed_by_foreign". Bỏ 2 khoá ngoại sai, không đổi dữ
 * liệu. Không trỏ lại sang admins: xoá admin (AdminManageController::destroy)
 * phải vẫn được, còn lịch sử nạp/bài viết thì hiện "—" cho admin đã xoá.
 */
return new class extends Migration
{
    /** Bảng => cột lưu admins.id đang bị khoá ngoại sang users. */
    private const COLUMNS = [
        'deposits' => 'processed_by',
        'posts'    => 'author_id',
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as $table => $column) {
            if ($this->hasForeignKeyToUsers($table, $column)) {
                // Theo mảng cột: MySQL/MariaDB ra đúng tên {bảng}_{cột}_foreign,
                // SQLite (test) không đặt tên khoá ngoại nên phải tìm theo cột.
                Schema::table($table, function (Blueprint $blueprint) use ($column) {
                    $blueprint->dropForeign([$column]);
                });
            }
        }
    }

    public function down(): void
    {
        // Không khôi phục: khoá ngoại sang users là sai và làm hỏng nạp tay.
    }

    private function hasForeignKeyToUsers(string $table, string $column): bool
    {
        return collect(Schema::getForeignKeys($table))->contains(
            fn ($fk) => $fk['columns'] === [$column] && $fk['foreign_table'] === 'users'
        );
    }
};
