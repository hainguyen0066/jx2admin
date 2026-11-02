<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDepositRequest;
use App\Models\Deposit;
use App\Models\User;
use App\Services\VnpayService;
use App\Services\VnptPayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Quản lý nạp tiền:
 *  - index: danh sách toàn bộ giao dịch (nạp tay + gateway) = log audit.
 *  - create/store: form admin nạp tay cho user (Momo/Ngân hàng/CTV).
 *  - createPaymentLink: tạo link thanh toán thử VNPay/VNPT Pay (sandbox).
 *
 * TODO (banking tự động): khi chọn xong dịch vụ đối soát (Casso/SePay...),
 * thêm webhook controller ghi vào deposits với method=bank_transfer,
 * source=gateway — schema đã sẵn sàng, không cần đổi cấu trúc bảng.
 */
class DepositController extends Controller
{
    /**
     * Danh sách giao dịch nạp, lọc theo ngày / phương thức / trạng thái / từ khoá.
     */
    public function index(Request $request): View
    {
        $status = $request->query('status', 'completed');
        $method = $request->query('method');
        $type   = $request->query('type');
        $source = $request->query('source');

        $deposits = Deposit::query()
            ->with(['user', 'processedBy'])
            ->when($source === 'manual', function ($query) {
                $query->where('source', 'manual');
            })
            ->when($type && $type !== 'all', function ($query) use ($type) {
                $query->where('type', $type);
            })
            ->when($request->filled('from'), function ($query) use ($request) {
                $query->whereDate('created_at', '>=', $request->date('from'));
            })
            ->when($request->filled('to'), function ($query) use ($request) {
                $query->whereDate('created_at', '<=', $request->date('to'));
            })
            ->when($method && $method !== 'all', function ($query) use ($method) {
                $query->where('method', $method);
            }, function ($query) use ($source) {
                // Nếu không phải xem nạp tay thì loại bỏ CTV
                if ($source !== 'manual') {
                    $query->where('method', '!=', 'ctv');
                }
            })
            ->when($status && $status !== 'all', function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = '%' . $request->string('q') . '%';

                // Tìm theo user (username/email/SĐT qua user_id) lẫn email/SĐT chép trong đơn.
                $query->where(function ($query) use ($keyword) {
                    $query->where('account', 'like', $keyword)
                        ->orWhereHas('user', fn ($q) => $q->where('username', 'like', $keyword)
                            ->orWhere('email', 'like', $keyword)
                            ->orWhere('phone', 'like', $keyword));
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        // Thống kê nhanh toàn bộ các giao dịch nạp tay
        $manualCount       = Deposit::where('source', 'manual')->count();
        $manualAmountTotal = (int) Deposit::where('source', 'manual')->where('status', 'completed')->sum('amount');
        $manualGoldTotal   = (int) Deposit::where('source', 'manual')->where('type', 'gold')->where('status', 'completed')->sum('amount_received');
        $manualPointTotal  = (int) Deposit::where('source', 'manual')->where('type', 'xu')->where('status', 'completed')->sum('amount_received');

        return view('admin.deposits.index', [
            'deposits'          => $deposits,
            'status'            => $status,
            'method'            => $method,
            'type'              => $type,
            'source'            => $source,
            'methods'           => Deposit::METHODS,
            'manualCount'       => $manualCount,
            'manualAmountTotal' => $manualAmountTotal,
            'manualGoldTotal'   => $manualGoldTotal,
            'manualPointTotal'  => $manualPointTotal,
        ]);
    }

    /**
     * Danh sách chuyên biệt: Toàn bộ giao dịch add KNB / nạp tiền bằng tay tại CMS (source=manual).
     */
    public function manual(Request $request): View
    {
        $request->merge(['source' => 'manual']);

        return $this->index($request);
    }

    /**
     * Form nạp tiền cho user (nhập tay).
     */
    public function create(Request $request): View
    {
        if ($request->user('admin')?->isSupport()) {
            abort(403, 'Bạn không có quyền thực hiện thao tác này (chỉ dành cho Quản trị viên).');
        }

        return view('admin.deposits.form', [
            'packages' => Deposit::packages(),
            'pointPer1000Vnd' => Deposit::POINT_PER_1000_VND,
            'promotionPercents' => Deposit::PROMOTION_PERCENTS,
            // Mỗi lần mở form một token mới; store() chỉ chấp nhận mỗi token một lần.
            'submitToken' => Str::random(40),
        ]);
    }

    /**
     * Lưu giao dịch nạp tay: tìm user theo tài khoản, TÍNH LẠI xu phía server,
     * tạo deposit completed và cộng số dư trong 1 DB transaction.
     */
    public function store(StoreDepositRequest $request): RedirectResponse
    {
        if ($request->user('admin')?->isSupport()) {
            abort(403, 'Bạn không có quyền nạp tiền / nạp KNB cho tài khoản người chơi.');
        }

        $data = $request->validated();

        // Tìm user theo thứ tự ưu tiên username → email → SĐT (khớp chính xác).
        // Không gộp bằng orWhere: 1 chuỗi có thể là username của user này nhưng
        // lại là SĐT của user khác — phải lấy đúng người theo thứ tự ưu tiên.
        $account = trim($data['account']);
        $user = null;
        foreach (['username', 'email', 'phone'] as $column) {
            $user = User::query()->where($column, $account)->first();
            if ($user !== null) {
                break;
            }
        }

        if ($user === null) {
            return back()
                ->withInput()
                ->with('error', "Không tìm thấy tài khoản \"{$account}\" (nhập tên tài khoản, email hoặc số điện thoại).");
        }

        // Điểm mấu chốt bảo mật: bỏ qua mọi giá trị "số xu nhận được" từ form,
        // luôn tính lại từ amount + promotion_percent phía server.
        $amountReceived = Deposit::calculateAmountReceived(
            (int) $data['amount'],
            (int) $data['promotion_percent']
        );

        // Chống nạp trùng: admin bấm 2 lần / trình duyệt gửi lại cùng form thì
        // request sau mang cùng token — Cache::add chỉ thành công 1 lần.
        if (! Cache::add('admin-deposit-submit:' . $data['submit_token'], true, now()->addMinutes(30))) {
            return redirect()
                ->route('admin.deposits.index')
                ->with('error', 'Yêu cầu nạp này đã được gửi trước đó, không nạp lại. Kiểm tra danh sách giao dịch bên dưới.');
        }

        $deposit = Deposit::query()->create([
            'user_id' => $user->id,
            'account' => $user->username ?: $account,
            'type' => $data['type'],
            'method' => $data['method'],
            'amount' => $data['amount'],
            'promotion_percent' => $data['promotion_percent'],
            'amount_received' => $amountReceived,
            'note' => $data['note'] ?? null,
            'status' => 'pending', // markCompleted() chuyển sang completed + cộng xu
            'source' => 'manual',
            'processed_by' => $request->user()->id,
        ]);

        $deposit->markCompleted();

        return redirect()
            ->route('admin.deposits.index')
            ->with('status', 'Đã nạp ' . number_format($amountReceived) . " KPoint cho {$user->username}.");
    }

    /**
     * Tạo link thanh toán thử qua cổng VNPay / VNPT Pay (test sandbox end-to-end).
     * Tạo deposit pending trước, callback IPN sẽ chuyển completed + cộng xu.
     */
    public function createPaymentLink(
        Request $request,
        VnpayService $vnpay,
        VnptPayService $vnptpay
    ): RedirectResponse {
        if ($request->user('admin')?->isSupport()) {
            abort(403, 'Bạn không có quyền thực hiện thao tác này (chỉ dành cho Quản trị viên).');
        }
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'gateway' => ['required', 'in:vnpay,vnptpay'],
            'amount' => ['required', 'integer', 'min:10000', 'max:1000000000'],
        ]);

        $user = User::query()->findOrFail($validated['user_id']);
        $amount = (int) $validated['amount'];
        $orderId = strtoupper($validated['gateway']) . '-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(6));

        $deposit = Deposit::query()->create([
            'user_id' => $user->id,
            'account' => $user->email ?? $user->phone, // user đăng ký mới có thể chưa có email
            'type' => 'xu',
            'method' => $validated['gateway'],
            'amount' => $amount,
            'promotion_percent' => 0, // nạp qua gateway không áp khuyến mãi tay
            'amount_received' => Deposit::calculateAmountReceived($amount, 0),
            'status' => 'pending',
            'source' => 'gateway',
            'processed_by' => $request->user()->id,
            'gateway_transaction_id' => $orderId,
        ]);

        try {
            if ($validated['gateway'] === 'vnpay') {
                $paymentUrl = $vnpay->buildPaymentUrl(
                    $orderId,
                    $amount,
                    'Nap KPoint tai khoan ' . $user->id,
                    $request->ip()
                );

                return back()->with('payment_url', $paymentUrl);
            }

            $result = $vnptpay->createQr($orderId, $amount, 'Nap KPoint tai khoan ' . $user->id, $request->ip());

            if (! $result['success']) {
                $deposit->markFailed($result['data']);

                return back()->with('error', 'VNPT Pay từ chối: ' . $result['message']);
            }

            return back()
                ->with('status', 'Đã tạo giao dịch VNPT Pay.')
                ->with('payment_qr', $result['data']['QR_DATA'] ?? null)
                ->with('payment_url', $result['data']['PAYMENT_URL'] ?? null);
        } catch (\RuntimeException $e) {
            $deposit->markFailed(['error' => $e->getMessage()]);

            return back()->with('error', $e->getMessage());
        }
    }
}
