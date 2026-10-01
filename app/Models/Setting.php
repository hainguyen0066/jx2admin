<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Bảng cấu hình dạng key-value, thay cho 3 thiết kế settings rời rạc của
 * hệ thống Yii2 cũ. Đọc qua Setting::get()/Setting::set() để luôn có cache.
 */
#[Fillable(['key', 'value', 'type', 'group'])]
class Setting extends Model
{
    /** Cache key lưu toàn bộ settings dưới dạng mảng key => value. */
    const CACHE_KEY = 'settings.all';

    /**
     * Lấy giá trị 1 setting theo key, có cache để tránh query lại mỗi request.
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $all = Cache::rememberForever(self::CACHE_KEY, function () {
            return self::query()->pluck('value', 'key')->all();
        });

        return $all[$key] ?? $default;
    }

    /**
     * Tạo/ghi đè giá trị 1 setting và xoá cache để lần đọc sau lấy giá trị mới.
     *
     * @param string $key
     * @param mixed $value
     * @return void
     */
    public static function set(string $key, mixed $value): void
    {
        self::query()->updateOrCreate(['key' => $key], ['value' => $value]);

        self::forgetCache();
    }

    /**
     * Xoá cache settings của admin VÀ của website (volam-laravel).
     *
     * Hai app dùng chung DB + cache store "database" nhưng tiền tố cache khác nhau (theo APP_NAME), nên
     * Cache::forget() ở đây không chạm tới cache của website — website sẽ hiện giá trị cũ tới 60 giây.
     * Xoá thẳng mọi dòng "<prefix>settings.all" trong bảng cache để thay đổi hiện ngay trên website.
     */
    public static function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);

        if (config('cache.default') !== 'database') {
            return;
        }

        $store = config('cache.stores.database', []);

        try {
            DB::connection($store['connection'] ?? null)
                ->table($store['table'] ?? 'cache')
                ->where('key', 'like', '%' . self::CACHE_KEY)
                ->delete();
        } catch (\Throwable $e) {
            report($e); // không chặn việc lưu cấu hình; website tự làm mới sau tối đa 60 giây
        }
    }
}
