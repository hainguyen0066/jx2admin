<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lịch sử thay đổi mật khẩu tài khoản người chơi.
 * Lưu lại mật khẩu cũ và mới (plain) để phục vụ việc:
 * - Khi khoá: rollpass ngẫu nhiên & đổi mật khẩu trong game.
 * - Khi mở khoá: khôi phục về mật khẩu cũ & đổi lại trong game.
 * - Lưu vết tất cả các lần đổi mật khẩu của Admin / User.
 */
#[Fillable([
    'user_id',
    'action',
    'old_password',
    'new_password',
    'actor_type',
    'actor_id',
    'actor_name',
    'ip',
    'user_agent',
    'game_synced',
    'game_response',
    'note',
])]
#[Hidden(['old_password', 'new_password'])]
class UserPasswordHistory extends Model
{
    public const UPDATED_AT = null;

    public const ACTION_LOCK_RANDOM    = 'lock_random';
    public const ACTION_UNLOCK_RESTORE = 'unlock_restore';
    public const ACTION_ADMIN_CHANGE   = 'admin_change';
    public const ACTION_USER_CHANGE    = 'user_change';

    public const ACTION_LABELS = [
        self::ACTION_LOCK_RANDOM    => 'Khoá tài khoản (mật khẩu ngẫu nhiên)',
        self::ACTION_UNLOCK_RESTORE => 'Mở khoá (khôi phục mật khẩu cũ)',
        self::ACTION_ADMIN_CHANGE   => 'Admin đổi mật khẩu',
        self::ACTION_USER_CHANGE    => 'Người chơi đổi mật khẩu',
    ];

    public const ACTOR_LABELS = [
        'user'   => 'Người dùng',
        'admin'  => 'Quản trị viên',
        'system' => 'Hệ thống',
    ];

    protected function casts(): array
    {
        return [
            'game_synced' => 'boolean',
            'created_at'  => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actionLabel(): string
    {
        return self::ACTION_LABELS[$this->action] ?? $this->action;
    }

    public function actorLabel(): string
    {
        $type = self::ACTOR_LABELS[$this->actor_type] ?? $this->actor_type;

        return $this->actor_name ? "{$type}: {$this->actor_name}" : $type;
    }
}
