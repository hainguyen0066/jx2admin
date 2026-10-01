<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Slider/banner hiển thị ở nhiều vị trí (zone) khác nhau trên frontend.
 */
#[Fillable(['zone', 'title', 'image', 'mobile_image', 'url', 'description', 'sort', 'status'])]
class Slider extends Model
{
    /**
     * Danh sách vị trí hợp lệ trên frontend => nhãn hiển thị trong admin.
     * Thêm vị trí mới: chỉ cần thêm 1 dòng ở đây, form admin tự cập nhật.
     */
    public const ZONES = [
        'home_hero' => 'Trang chủ - Banner chính',
        'home_news' => 'Trang chủ - Banner cạnh bảng tin',
        'sidebar' => 'Cột bên (sidebar)',
        'category_top' => 'Đầu trang danh mục',
        'footer' => 'Cuối trang (footer)',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => 'boolean',
        ];
    }

    /**
     * Scope: slider đang bật của một vị trí, đúng thứ tự hiển thị.
     * Frontend gọi: Slider::forZone('home_hero')->get()
     */
    public function scopeForZone(Builder $query, string $zone): Builder
    {
        return $query
            ->where('zone', $zone)
            ->where('status', true)
            ->orderBy('sort');
    }
}
