<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use App\Observers\UserObserver;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// 'role', 'status', 'xu_balance' KHÔNG nằm trong Fillable: đây là các trường
// nhạy cảm (phân quyền/số dư), không được phép gán hàng loạt từ input người
// dùng (form đăng ký công khai). Muốn đổi phải gán trực tiếp thuộc tính trong
// code tin cậy (seeder, DepositController, UserController::toggleStatus...).
// 'plain_password': mật khẩu dạng rõ, lưu theo yêu cầu vận hành để admin xem/tạo lại
// tài khoản game. Luôn nằm trong Hidden để không bao giờ lọt ra JSON/API.
#[Fillable(['name', 'username', 'email', 'phone', 'birthday', 'gender', 'address', 'password', 'plain_password', 'pre_lock_plain_password'])]
#[Hidden(['password', 'plain_password', 'pre_lock_plain_password', 'remember_token'])]
#[ObservedBy([UserObserver::class])] // ghi lịch sử thay đổi thông tin (user_change_logs)
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'xu_balance' => 'integer',
            'birthday' => 'date',
            'game_synced_at' => 'datetime',
        ];
    }

    /** User đã chắc chắn có tài khoản trong game chưa. */
    public function hasGameAccount(): bool
    {
        return $this->game_synced_at !== null;
    }

    /**
     * Kiểm tra số điện thoại đã có tài khoản nào bị khoá hay chưa.
     */
    public static function hasLockedAccountWithPhone(string $phone): bool
    {
        return static::query()
            ->where('phone', $phone)
            ->where('status', 'locked')
            ->exists();
    }

    /**
     * Lưu mật khẩu rõ khi biết chắc nó đúng (đăng nhập thành công, đổi mật khẩu).
     * Dùng cho user cũ đăng ký trước khi có cột plain_password.
     */
    public function rememberPlainPassword(string $plain): void
    {
        if ($this->plain_password !== $plain) {
            $this->forceFill(['plain_password' => $plain])->save();
        }
    }

    /** Đánh dấu đã có tài khoản game (chỉ gọi khi API game xác nhận). */
    public function markGameSynced(): void
    {
        if ($this->game_synced_at === null) {
            $this->forceFill(['game_synced_at' => now()])->save();
        }
    }

    /**
     * Các bài viết do user này làm tác giả.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\App\Models\Post>
     */
    public function posts()
    {
        return $this->hasMany(Post::class, 'author_id');
    }

    /**
     * Lịch sử thay đổi thông tin (mới nhất trước).
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\App\Models\UserChangeLog>
     */
    public function changeLogs()
    {
        return $this->hasMany(UserChangeLog::class)->latest('id');
    }

    /**
     * Toàn bộ giao dịch nạp (thủ công + gateway) của user này.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\App\Models\Deposit>
     */
    public function deposits()
    {
        return $this->hasMany(Deposit::class);
    }

    /**
     * Lịch sử đổi KPoint sang KNB của user này.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\App\Models\KnbExchange>
     */
    public function knbExchanges()
    {
        return $this->hasMany(KnbExchange::class);
    }

    /**
     * Lịch sử giải kẹt tài khoản game (Kick Game).
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\App\Models\GameKickLog>
     */
    public function gameKickLogs()
    {
        return $this->hasMany(GameKickLog::class)->latest('id');
    }

    /**
     * Lịch sử thay đổi mật khẩu tài khoản (khoá rollpass, mở khoá khôi phục, đổi pass).
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\App\Models\UserPasswordHistory>
     */
    public function passwordHistories()
    {
        return $this->hasMany(UserPasswordHistory::class)->latest('id');
    }

    /**
     * Danh sách lịch sử mật khẩu (kết hợp user_password_histories và user_change_logs).
     *
     * @return \Illuminate\Support\Collection<int, object>
     */
    public function allPasswordHistories()
    {
        $histories = $this->passwordHistories()->get()->map(function ($h) {
            return (object) [
                'id'           => 'hist_' . $h->id,
                'created_at'   => $h->created_at,
                'action_label' => $h->actionLabel(),
                'actor_label'  => $h->actorLabel(),
                'actor_type'   => $h->actor_type,
                'old_password' => $h->old_password,
                'new_password' => $h->new_password,
                'ip'           => $h->ip,
                'user_agent'   => $h->user_agent,
                'note'         => $h->note,
            ];
        });

        // Tìm thêm từ user_change_logs nếu có trường password mà chưa có trong histories
        $changeLogs = $this->changeLogs()
            ->where(function ($q) {
                $q->where('action', 'like', '%mật khẩu%')
                  ->orWhereNotNull('changed_fields->password');
            })
            ->get();

        foreach ($changeLogs as $cl) {
            $exists = $histories->contains(function ($h) use ($cl) {
                return $cl->created_at && $h->created_at && abs($h->created_at->diffInSeconds($cl->created_at)) <= 10;
            });

            if (! $exists) {
                $pair = $cl->changed_fields['password'] ?? [null, null];
                [$old, $new] = is_array($pair) ? $pair + [null, null] : [null, $pair];
                if ($old !== null || $new !== null) {
                    $histories->push((object) [
                        'id'           => 'log_' . $cl->id,
                        'created_at'   => $cl->created_at,
                        'action_label' => $cl->action ?: 'Thay đổi mật khẩu',
                        'actor_label'  => $cl->actorLabel(),
                        'actor_type'   => $cl->actor_type,
                        'old_password' => $old,
                        'new_password' => $new,
                        'ip'           => $cl->ip,
                        'user_agent'   => $cl->user_agent,
                        'note'         => null,
                    ]);
                }
            }
        }

        return $histories->sortByDesc('created_at')->values();
    }
}
