<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

/**
 * Giao dịch nạp tiền/xu — bảng hợp nhất cho cả nạp tay (admin) lẫn nạp qua
 * cổng thanh toán (VNPay/VNPT Pay). Danh sách deposits chính là log audit.
 *
 * QUY TẮC AN TOÀN: amount_received không bao giờ nhận từ client — luôn tính
 * bằng calculateAmountReceived() phía server; cộng số dư qua markCompleted()
 * trong DB transaction để log và xu_balance không bao giờ lệch nhau.
 */
#[Fillable([
    'user_id', 'account', 'type', 'method', 'amount',
    'promotion_percent', 'amount_received', 'note',
    'status', 'source', 'processed_by',
    'gateway_transaction_id', 'gateway_response',
])]
class Deposit extends Model
{
    /**
     * Giờ lưu created_at/updated_at của đơn nạp. Site chính (VNPay) ghi giờ VN;
     * admin phải ghi cùng múi giờ, kể cả khi APP_TIMEZONE trên server cms sai —
     * nếu không, đơn nạp tay bị lưu giờ UTC (lệch -7h) và tụt xuống cuối danh
     * sách sắp theo created_at (sự cố đơn #1126, 10/2026).
     */
    public const TIMEZONE = 'Asia/Ho_Chi_Minh';

    /** Đơn giá quy đổi cũ: 1 xu = 1000 VND (trước khuyến mãi). Giữ lại để tương thích code cũ. */
    public const VND_PER_XU = 1000;

    /** Tỉ giá K Point hiện hành: 9 point / 1.000đ (1.000 VND = 9 KPoint). */
    public const POINT_PER_1000_VND = 9;

    /** Gói nạp mặc định fallback nếu setting deposit_packages trống/hỏng. */
    public const PACKAGES = [
        ['amount' => 10_000, 'point' => 90],
        ['amount' => 50_000, 'point' => 450],
        ['amount' => 100_000, 'point' => 900],
        ['amount' => 200_000, 'point' => 1_800],
        ['amount' => 300_000, 'point' => 2_700],
        ['amount' => 500_000, 'point' => 4_500],
        ['amount' => 1_000_000, 'point' => 9_000],
        ['amount' => 2_000_000, 'point' => 18_000],
        ['amount' => 3_000_000, 'point' => 27_000],
        ['amount' => 5_000_000, 'point' => 45_000],
        ['amount' => 10_000_000, 'point' => 90_000],
        ['amount' => 20_000_000, 'point' => 200_000],
    ];

    /** Các mức khuyến mãi hợp lệ (%). */
    public const PROMOTION_PERCENTS = [0, 5, 10, 20];

    /** Nhãn hiển thị các phương thức nạp. */
    public const METHODS = [
        'momo' => 'Momo',
        'bank_transfer' => 'Ngân hàng',
        'ctv' => 'CTV',
        'vnpay' => 'VNPay',
        'vnptpay' => 'VNPT Pay',
    ];

    /**
     * Nhãn hiển thị loại hình nạp. 'gold' chỉ còn để hiển thị đơn cũ: Vàng là
     * tiền/vật phẩm trong game, KHÁC KPoint, web không có luồng nạp vàng —
     * form nạp tay chỉ cho chọn 'xu' (xem StoreDepositRequest).
     */
    public const TYPES = [
        'xu' => 'Nạp KPoint',
        'gold' => 'Nạp vàng',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'promotion_percent' => 'integer',
            'amount_received' => 'integer',
            'gateway_response' => 'array',
        ];
    }

    /**
     * Mọi timestamp của Deposit (tạo đơn, markCompleted/markFailed) lấy giờ VN.
     */
    public function freshTimestamp(): Carbon
    {
        return Date::now(self::TIMEZONE);
    }

    /**
     * User được nạp.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Admin đã thao tác (với nạp tay).
     */
    public function processedBy(): BelongsTo
    {
        // processed_by = admins.id (guard "admin"), không phải users.id.
        return $this->belongsTo(Admin::class, 'processed_by');
    }

    /**
     * Danh sách gói nạp đang áp dụng: đọc từ setting `deposit_packages`.
     *
     * @return array<int, array{amount: int, point: int}>
     */
    public static function packages(): array
    {
        $decoded = json_decode((string) Setting::get('deposit_packages', ''), true);

        if (! is_array($decoded)) {
            return self::PACKAGES;
        }

        $packages = [];
        foreach ($decoded as $row) {
            $amount = (int) ($row['amount'] ?? 0);
            $point  = (int) ($row['point'] ?? 0);

            if ($amount > 0 && $point > 0) {
                $packages[$amount] = ['amount' => $amount, 'point' => $point];
            }
        }

        if ($packages === []) {
            return self::PACKAGES;
        }

        ksort($packages);

        return array_values($packages);
    }

    /**
     * Tìm gói nạp cố định khớp đúng số tiền. Trả về null nếu không khớp.
     */
    public static function packageFor(int $amount): ?array
    {
        foreach (self::packages() as $package) {
            if ($package['amount'] === $amount) {
                return $package;
            }
        }

        return null;
    }

    /**
     * Công thức quy đổi KPoint:
     * - Khớp gói nạp đã cấu hình: lấy đúng KPoint của gói đó (hỗ trợ các gói ưu đãi).
     * - Số tiền khác: tính theo tỉ giá chuẩn 1.000 VNĐ = 9 KPoint (POINT_PER_1000_VND = 9).
     * - Cộng thêm khuyến mãi % nếu có.
     */
    public static function calculateAmountReceived(int $amount, int $promotionPercent = 0): int
    {
        if ($amount <= 0) {
            return 0;
        }

        $pkg = self::packageFor($amount);
        $basePoint = $pkg !== null
            ? (int) $pkg['point']
            : (int) floor(($amount * self::POINT_PER_1000_VND) / 1000);

        if ($promotionPercent > 0) {
            return (int) floor($basePoint * (1 + $promotionPercent / 100));
        }

        return $basePoint;
    }

    /**
     * Đánh dấu giao dịch hoàn tất và cộng xu cho user trong cùng 1 DB transaction.
     *
     * Idempotent kể cả khi nhiều request chạy song song (IPN + return URL tới
     * cùng một giây, VNPay retry IPN, lệnh vnpay:reconcile-pending...): việc
     * chuyển pending → completed là một câu UPDATE có điều kiện, DB chỉ cho
     * đúng một request đổi được dòng và chỉ request đó được cộng xu. Không
     * được kiểm tra $this->status trong RAM — mỗi request giữ bản đọc cũ của
     * riêng nó nên cả hai đều thấy "pending" (lỗi cộng 2 lần 10/2026).
     *
     * @param array|null $gatewayResponse payload callback từ cổng thanh toán (nếu có)
     * @return bool true nếu chính lần gọi này đã cộng xu
     */
    public function markCompleted(?array $gatewayResponse = null): bool
    {
        $credited = DB::transaction(function () use ($gatewayResponse) {
            if (! $this->claimPending('completed', $gatewayResponse)) {
                return false;
            }

            if ($this->user_id !== null) {
                User::query()->whereKey($this->user_id)->increment('xu_balance', $this->amount_received);
            }

            return true;
        });

        $this->refresh();

        return $credited;
    }

    /**
     * Đánh dấu giao dịch thất bại, lưu payload callback để đối soát. Chỉ áp
     * dụng cho đơn còn pending — cùng lý do race như markCompleted(), không
     * để một callback thất bại tới song song ghi đè đơn vừa được cộng xu.
     *
     * @return bool true nếu chính lần gọi này đã chuyển đơn sang failed
     */
    public function markFailed(?array $gatewayResponse = null): bool
    {
        $changed = $this->claimPending('failed', $gatewayResponse);

        $this->refresh();

        return $changed;
    }

    /**
     * Chuyển đơn từ pending sang $status bằng UPDATE có điều kiện.
     * Trả về true nếu đúng 1 dòng được đổi (request này "thắng").
     */
    private function claimPending(string $status, ?array $gatewayResponse): bool
    {
        $changes = [
            'status'     => $status,
            'updated_at' => $this->freshTimestampString(),
        ];

        if ($gatewayResponse !== null) {
            $changes['gateway_response'] = json_encode($gatewayResponse);
        }

        return static::query()
            ->whereKey($this->getKey())
            ->where('status', 'pending')
            ->update($changes) === 1;
    }
}
