<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Bài viết tin tức. Một bài thuộc nhiều danh mục (pivot category_post).
 * author_id không nằm trong Fillable — luôn gán từ auth()->id() trong controller.
 */
#[Fillable([
    'title', 'slug', 'excerpt', 'content', 'thumbnail',
    'status', 'is_pinned', 'is_featured', 'published_at',
    'meta_title', 'meta_description', 'meta_keywords',
])]
class Post extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /**
     * Booted: đồng bộ is_pinned và is_featured khi lưu để code cũ hay mới đều tương thích.
     */
    protected static function booted(): void
    {
        static::saving(function (Post $post) {
            if ($post->isDirty('is_pinned') && !$post->isDirty('is_featured')) {
                $post->is_featured = (bool) $post->is_pinned;
            } elseif ($post->isDirty('is_featured') && !$post->isDirty('is_pinned')) {
                $post->is_pinned = (bool) $post->is_featured;
            }
        });
    }

    /**
     * Tác giả bài viết.
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * Các danh mục của bài viết (nhiều-nhiều qua category_post).
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    /**
     * Scope: chỉ lấy bài đã đăng và đến giờ đăng.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', 'published')
            ->where('published_at', '<=', now());
    }

    /**
     * Scope: chỉ lấy bài viết đã ghim.
     */
    public function scopePinned(Builder $query): Builder
    {
        return $query->where('is_pinned', true);
    }
}
