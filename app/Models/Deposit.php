<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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

    /** Nhãn hiển thị loại hình nạp. */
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
        return $this->belongsTo(User::class, 'processed_by');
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
     * Idempotent: giao dịch đã completed thì gọi lại không cộng trùng.
     *
     * @param array|null $gatewayResponse payload callback từ cổng thanh toán (nếu có)
     */
    public function markCompleted(?array $gatewayResponse = null): void
    {
        if ($this->status === 'completed') {
            return;
        }

        DB::transaction(function () use ($gatewayResponse) {
            $this->status = 'completed';

            if ($gatewayResponse !== null) {
                $this->gateway_response = $gatewayResponse;
            }

            $this->save();

            if ($this->user_id !== null) {
                // increment nguyên tử ở tầng SQL, tránh race khi 2 giao dịch cùng lúc.
                User::query()->whereKey($this->user_id)->increment('xu_balance', $this->amount_received);
            }
        });
    }

    /**
     * Đánh dấu giao dịch thất bại, lưu payload callback để đối soát.
     */
    public function markFailed(?array $gatewayResponse = null): void
    {
        if ($this->status === 'completed') {
            return; // không hạ cấp giao dịch đã hoàn tất
        }

        $this->status = 'failed';

        if ($gatewayResponse !== null) {
            $this->gateway_response = $gatewayResponse;
        }

        $this->save();
    }
}
