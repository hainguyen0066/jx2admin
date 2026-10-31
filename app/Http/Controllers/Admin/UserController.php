<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserPasswordHistory;
use App\Services\AgencyReportService;
use App\Services\GameApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Quản lý người dùng: xem danh sách, xem hồ sơ + lịch sử nạp, sửa thông tin, khoá/mở khoá.
 * Không có chức năng xoá — khoá tài khoản là thao tác an toàn, đảo ngược được.
 */
class UserController extends Controller
{
    /**
     * Gợi ý user cho ô "Tài khoản" ở form nạp tay — tìm theo username/tên/email/SĐT,
     * ưu tiên khớp đầu chuỗi username.
     */
    public function search(Request $request): JsonResponse
    {
        $term = trim((string) $request->input('q', ''));

        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $escaped = addcslashes($term, '%_\\');
        $like    = '%' . $escaped . '%';

        $users = User::query()
            ->when($request->user('admin')?->isSupport(), fn ($q) => $q->where('role', '!=', 'admin'))
            ->where(fn ($q) => $q->where('username', 'like', $like)
                ->orWhere('name', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('phone', 'like', $like))
            ->orderByRaw('CASE WHEN username = ? THEN 0 WHEN username LIKE ? THEN 1 ELSE 2 END', [$term, $escaped . '%'])
            ->orderBy('username')
            ->limit(10)
            ->get(['id', 'username', 'name', 'email', 'phone', 'xu_balance', 'status']);

        return response()->json($users);
    }

    /**
     * Danh sách user, tìm theo username/tên/email/SĐT, lọc theo trạng thái + TK game.
     */
    public function index(Request $request, AgencyReportService $agencyReports): View
    {
        $isSupport = $request->user('admin')?->isSupport();

        $users = User::query()
            // Support hoàn toàn không nhìn thấy tài khoản cấp Admin
            ->when($isSupport, fn ($q) => $q->where('role', '!=', 'admin'))
            ->when(! $isSupport && $request->filled('role'), function ($query) use ($request) {
                $query->where('role', $request->string('role'));
            })
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = '%' . $request->string('q') . '%';
                $query->where(function ($q) use ($keyword) {
                    $q->where('username', 'like', $keyword)
                        ->orWhere('name', 'like', $keyword)
                        ->orWhere('email', 'like', $keyword)
                        ->orWhere('phone', 'like', $keyword);
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status'));
            })
            ->when($request->input('game') === 'none', fn ($q) => $q->whereNull('game_synced_at'))
            ->when($request->input('game') === 'ok',   fn ($q) => $q->whereNotNull('game_synced_at'))
            // KNB đã nạp trên web: KNB đổi từ Point (knb_exchanges) + nạp vàng admin (deposits type gold)
            ->withSum(['knbExchanges as web_exchanged_knb' => fn ($q) => $q->where('status', 'completed')], 'knb_amount')
            ->withSum(['deposits as web_direct_gold' => fn ($q) => $q->where('status', 'completed')->where('type', 'gold')], 'amount_received')
            // KPoint đã nạp trên web: đơn nạp KPoint hoàn tất (gồm cả CTV).
            ->withSum(['deposits as web_kpoint' => fn ($q) => $q->where('status', 'completed')->where('type', 'xu')], 'amount_received')
            ->orderByDesc('id') // người dùng mới nhất lên đầu
            ->paginate(20)
            ->withQueryString();

        // KPoint đại lý đã nạp vào TK game của các user trong trang (một lệnh gọi agency-v2).
        $agencyKpoint = $agencyReports->accounts($users->pluck('username')->filter()->all());

        $statsQuery = User::query()
            ->when($isSupport, fn ($q) => $q->where('role', '!=', 'admin'));

        $gameStats = [
            'total' => (clone $statsQuery)->count(),
            'none'  => (clone $statsQuery)->whereNull('game_synced_at')->count(),
        ];

        return view('admin.users.index', compact('users', 'gameStats', 'agencyKpoint'));
    }

    /** Mỗi lần bấm "Check khoản Ingame" xử lý tối đa bấy nhiêu user (mỗi request API ~10s timeout). */
    private const CHECK_GAME_BATCH = 50;

    /**
     * "Check khoản Ingame": hỏi checkuser.php cho các user chưa đánh dấu
     * game_synced_at (theo bộ lọc đang xem). Có trong game → đánh dấu; ngoài ra
     * KHÔNG thao tác gì thêm (không tạo, không đổi mật khẩu).
     */
    public function checkGame(Request $request, GameApiService $gameApi): RedirectResponse
    {
        $users = User::query()
            ->where('role', 'user')
            ->whereNull('game_synced_at')
            ->whereNotNull('username')
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = '%' . $request->string('q') . '%';
                $query->where(function ($q) use ($keyword) {
                    $q->where('username', 'like', $keyword)
                        ->orWhere('name', 'like', $keyword)
                        ->orWhere('email', 'like', $keyword)
                        ->orWhere('phone', 'like', $keyword);
                });
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderBy('id')
            ->limit(self::CHECK_GAME_BATCH)
            ->get();

        if ($users->isEmpty()) {
            return back()->with('status', 'Không có user nào cần kiểm tra (tất cả đã được đánh dấu có tài khoản game).');
        }

        $synced = $missing = $failed = 0;
        $missingNames = [];
        foreach ($users as $user) {
            $r = $gameApi->checkExists($user->username);
            if (! $r['ok']) {
                $failed++;
                Log::warning("checkGame: không hỏi được máy chủ game cho user #{$user->id} ({$user->username}): {$r['message']}");
                continue;
            }
            if ($r['exists']) {
                $user->markGameSynced();
                $synced++;
            } else {
                $missing++;
                $missingNames[] = $user->username;
            }
        }

        $msg = "Đã kiểm tra {$users->count()} user: {$synced} có tài khoản game (đã đánh dấu), {$missing} chưa có";
        if ($missingNames !== []) {
            $msg .= ' (' . implode(', ', array_slice($missingNames, 0, 10)) . (count($missingNames) > 10 ? ', …' : '') . ')';
        }
        if ($failed > 0) {
            $msg .= ", {$failed} lỗi kết nối (xem log)";
        }
        $msg .= '.';
        if ($users->count() === self::CHECK_GAME_BATCH) {
            $msg .= ' Còn user chưa kiểm tra — bấm lại để tiếp tục.';
        }

        return back()->with($failed > 0 && $synced === 0 ? 'error' : 'status', $msg);
    }

    /**
     * Form tạo tài khoản người dùng từ admin.
     */
    public function create(): View
    {
        return view('admin.users.create');
    }

    /**
     * Tạo tài khoản mới — cùng bộ thông tin như form đăng ký ngoài frontend,
     * nhưng KHÔNG cần xác thực OTP, không áp giới hạn số tài khoản trên
     * mỗi số điện thoại / email, email và SĐT đều không bắt buộc và SĐT
     * không kiểm tra định dạng (admin là nguồn tin cậy).
     *
     * Tạo tài khoản game TRƯỚC, thất bại thì không tạo user web.
     */
    public function store(Request $request, GameApiService $gameApi): RedirectResponse
    {
        // Username luôn lưu chữ thường (game không phân biệt hoa/thường).
        $request->merge(['username' => strtolower(trim((string) $request->input('username')))]);

        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'birthday' => ['required', 'date', 'before_or_equal:' . Carbon::now()->subYears(18)->toDateString()],
            'phone'    => ['nullable', 'string', 'max:20'],
            'email'    => ['nullable', 'string', 'email', 'max:255'],
            'username' => ['required', 'string', 'min:8', 'max:16', 'regex:/^[a-zA-Z0-9]+$/', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6', 'max:32'],
            'gender'   => ['required', 'integer', 'in:1,2'],
            'address'  => ['nullable', 'string', 'max:255'],
            'role'     => ['nullable', 'in:user,admin'],
        ], [
            'name.required'            => 'Vui lòng nhập họ tên.',
            'birthday.required'        => 'Vui lòng nhập ngày sinh.',
            'birthday.before_or_equal' => 'Người chơi đăng ký phải đủ 18 tuổi trở lên.',
            'phone.max'                => 'Số điện thoại tối đa 20 ký tự.',
            'email.email'              => 'Email không đúng định dạng.',
            'username.required'        => 'Vui lòng nhập tên đăng nhập.',
            'username.min'             => 'Tên đăng nhập từ 8-16 ký tự.',
            'username.max'             => 'Tên đăng nhập từ 8-16 ký tự.',
            'username.regex'           => 'Tên đăng nhập chỉ gồm chữ cái và số, không dùng ký tự đặc biệt.',
            'username.unique'          => 'Tên đăng nhập đã tồn tại.',
            'password.required'        => 'Vui lòng nhập mật khẩu.',
            'password.min'             => 'Mật khẩu tối thiểu 6 ký tự.',
            'password.max'             => 'Mật khẩu tối đa 32 ký tự.',
            'gender.required'          => 'Vui lòng chọn giới tính.',
            'gender.in'                => 'Vui lòng chọn giới tính.',
        ]);

        // Chặn nếu số điện thoại đã có tài khoản bị khoá
        if (! empty($validated['phone']) && User::hasLockedAccountWithPhone($validated['phone'])) {
            return back()->withInput()->with('error', 'Số điện thoại này đã có tài khoản bị khoá, không thể tạo tài khoản mới.');
        }

        // 1. Tạo tài khoản game TRƯỚC — thất bại thì không tạo user web.
        $result = $gameApi->createAccount($validated['username'], $validated['password']);
        if (! $result['ok']) {
            return back()->withInput()->with('error', 'Tạo tài khoản thất bại: ' . $result['message']);
        }

        // 2. Game đã tạo xong thì mới ghi user xuống web.
        try {
            $user = User::query()->create([
                'name'     => $validated['name'],
                'username' => $validated['username'],
                'email'    => $validated['email'] ?? null,
                'phone'    => $validated['phone'] ?? null,
                'birthday' => $validated['birthday'],
                'gender'   => $validated['gender'],
                'address'  => $validated['address'] ?? null,
                'password' => Hash::make($validated['password']),
                'plain_password' => $validated['password'],
            ]);
            // Chỉ Admin cấp cao mới được gán quyền Admin cho user khi tạo
            if ($request->user('admin')->isAdmin() && $request->input('role') === 'admin') {
                $user->role = 'admin';
            }
            $user->forceFill(['game_synced_at' => now()])->save(); // register.php đã OK ở bước 1
        } catch (\Throwable $e) {
            Log::error('admin store user: đã tạo trong game nhưng lỗi khi lưu web — ' . $e->getMessage());

            return back()->withInput()->with('error', 'Tài khoản game đã được tạo nhưng chưa lưu được trên web, vui lòng liên hệ quản trị.');
        }

        return redirect()
            ->route('admin.users.show', $user)
            ->with('status', "Đã tạo tài khoản {$user->username} (cả web và trong game).");
    }

    public function show(Request $request, User $user, AgencyReportService $agencyReports): View|RedirectResponse
    {
        // Support hoàn toàn không được xem thông tin tài khoản cấp độ Admin
        if ($user->role === 'admin' && $request->user('admin')?->isSupport()) {
            return redirect()->route('admin.users.index')
                ->with('error', 'Bạn không có quyền xem thông tin tài khoản này.');
        }

        $deposits = $user->deposits()
            ->with('processedBy')
            ->latest()
            ->paginate(20);

        // KNB nạp từ web: Đổi từ Point (knb_exchanges) + nạp vàng admin (deposits type gold)
        $webExchangedKnb = (int) $user->knbExchanges()->where('status', 'completed')->sum('knb_amount');
        $webDirectGold   = (int) $user->deposits()->where('status', 'completed')->where('type', 'gold')->sum('amount_received');
        $webKnb          = $webExchangedKnb + $webDirectGold;

        // KNB từ đại lý:
        $agencyKnb     = 0;
        $agencyCount   = 0;
        $agencyOk      = false;
        $agencyMessage = null;

        if (! empty($user->username)) {
            $agencyRes     = $agencyReports->accounts([$user->username]);
            $agencyOk      = (bool) ($agencyRes['ok'] ?? false);
            $agencyMessage = $agencyRes['message'] ?? null;
            $agencyRow     = $agencyRes['data'][mb_strtolower((string) $user->username)] ?? null;
            if ($agencyRow) {
                $agencyKnb   = (int) ($agencyRow['knb_amount'] ?? 0);
                $agencyCount = (int) ($agencyRow['count'] ?? 0);
            }
        }

        $totalKnb = $webKnb + $agencyKnb;

        $knbStats = [
            'total'         => $totalKnb,
            'web'           => $webKnb,
            'web_exchange'  => $webExchangedKnb,
            'web_gold'      => $webDirectGold,
            'agency'        => $agencyKnb,
            'agency_count'  => $agencyCount,
            'agency_ok'     => $agencyOk,
            'agency_msg'    => $agencyMessage,
        ];

        // Danh sách tài khoản khác chung SĐT (nếu có)
        $samePhoneUsers = ! empty($user->phone)
            ? User::where('phone', $user->phone)->where('id', '!=', $user->id)->get()
            : collect();

        // Lịch sử mật khẩu (pass cũ & mới)
        $passwordHistories = $user->allPasswordHistories();

        return view('admin.users.show', compact('user', 'deposits', 'knbStats', 'samePhoneUsers', 'passwordHistories'));
    }

    /**
     * Form sửa thông tin cá nhân của user.
     */
    public function edit(Request $request, User $user): View|RedirectResponse
    {
        // Chặn Support truy cập trang sửa thông tin tài khoản cấp độ Admin
        if ($user->role === 'admin' && $request->user('admin')->isSupport()) {
            return redirect()->route('admin.users.index')
                ->with('error', 'Bạn không có quyền xem thông tin tài khoản này.');
        }

        return view('admin.users.edit', compact('user'));
    }

    /**
     * Admin cập nhật thông tin cá nhân cho user (họ tên, ngày sinh, SĐT, email,
     * giới tính, địa chỉ). Không đổi username (gắn với tài khoản game) và không
     * đổi mật khẩu ở đây (có form riêng, phải đồng bộ với game).
     *
     * Giống lúc tạo: email/SĐT không bắt buộc, SĐT không kiểm tra định dạng và
     * không giới hạn số tài khoản trên mỗi SĐT/email. Thay đổi được UserObserver
     * ghi vào lịch sử.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        // Chặn Support sửa thông tin tài khoản cấp độ Admin
        if ($user->role === 'admin' && $request->user('admin')->isSupport()) {
            return back()->with('error', 'Tài khoản này ở cấp độ Admin. Support không thể chỉnh sửa.');
        }

        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'role'     => ['nullable', 'in:user,admin'],
            'birthday' => ['nullable', 'date', 'before_or_equal:' . Carbon::now()->subYears(18)->toDateString()],
            'phone'    => ['nullable', 'string', 'max:20'],
            'email'    => ['nullable', 'string', 'email', 'max:255'],
            'gender'   => ['nullable', 'integer', 'in:1,2'],
            'address'  => ['nullable', 'string', 'max:255'],
        ], [
            'name.required'            => 'Vui lòng nhập họ tên.',
            'birthday.before_or_equal' => 'Người chơi phải đủ 18 tuổi trở lên.',
            'phone.max'                => 'Số điện thoại tối đa 20 ký tự.',
            'email.email'              => 'Email không đúng định dạng.',
            'gender.in'                => 'Giới tính không hợp lệ.',
        ]);

        $user->fill([
            'name'     => $validated['name'],
            'birthday' => $validated['birthday'] ?? null,
            'phone'    => $validated['phone'] ?? null,
            'email'    => $validated['email'] ?? null,
            'gender'   => $validated['gender'] ?? null,
            'address'  => $validated['address'] ?? null,
        ]);

        // Chỉ Admin cấp cao mới được đổi cấp độ tài khoản (role)
        if ($request->user('admin')->isAdmin() && $request->filled('role')) {
            $user->role = $request->input('role') === 'admin' ? 'admin' : 'user';
        }

        if (! $user->isDirty()) {
            return redirect()->route('admin.users.show', $user)->with('status', 'Không có thay đổi nào.');
        }

        $user->save();

        return redirect()
            ->route('admin.users.show', $user)
            ->with('status', "Đã cập nhật thông tin tài khoản {$user->username}.");
    }

    /** Lịch sử thay đổi thông tin của user (ghi bởi UserObserver). */
    public function changes(Request $request, User $user): View|RedirectResponse
    {
        // Chặn Support xem lịch sử thay đổi thông tin của tài khoản Admin
        if ($user->role === 'admin' && $request->user('admin')->isSupport()) {
            return redirect()->route('admin.users.index')
                ->with('error', 'Bạn không có quyền xem thông tin tài khoản này.');
        }

        $logs = $user->changeLogs()->paginate(30);

        return view('admin.users.changes', compact('user', 'logs'));
    }

    /**
     * Khoá tài khoản: khoá TẤT CẢ các tài khoản chung SĐT (nếu có SĐT).
     * Mở khoá tài khoản: chỉ mở khoá DUY NHẤT tài khoản được chọn ($user).
     *
     * Khi khoá: lưu lại mật khẩu cũ, tự động rollpass ngẫu nhiên mới và đồng bộ đổi pass trong game cho tất cả tài khoản chung SĐT.
     * Khi mở khoá: tự động khôi phục lại mật khẩu cũ trước khi khoá (cả web lẫn game) cho riêng tài khoản được chọn.
     */
    public function toggleStatus(Request $request, User $user, GameApiService $gameApi): RedirectResponse
    {
        $admin = $request->user('admin');

        if ($user->id === $admin->id && $user->role === 'admin') {
            return back()->with('error', 'Không thể khoá tài khoản của chính bạn.');
        }

        // Chặn Support khoá tài khoản cấp Admin
        if ($user->role === 'admin' && $admin->isSupport()) {
            return back()->with('error', 'Tài khoản này ở cấp độ Admin. Support không thể khoá hoặc mở khoá.');
        }

        $newStatus = $user->status === 'locked' ? 'active' : 'locked';

        if ($newStatus === 'locked') {
            // 1. KHI KHOÁ: Khoá tất cả tài khoản chung SĐT (nếu có SĐT)
            $phone = trim((string) ($user->phone ?? ''));

            if ($phone !== '') {
                // Lấy tất cả user cùng SĐT mà chưa bị khoá
                $targetsToLock = User::where('phone', $phone)
                    ->where('status', '!=', 'locked')
                    ->get();
            } else {
                $targetsToLock = collect([$user]);
            }

            // Đảm bảo $user luôn có trong danh sách nếu chưa bị khoá
            if (! $targetsToLock->contains('id', $user->id) && $user->status !== 'locked') {
                $targetsToLock->push($user);
            }

            // Lọc an toàn
            $targetsToLock = $targetsToLock->filter(function (User $t) use ($admin) {
                // Không khoá chính admin đang thao tác
                if ($t->id === $admin->id && $t->role === 'admin') {
                    return false;
                }
                // Support không khoá tài khoản Admin
                if ($t->role === 'admin' && $admin->isSupport()) {
                    return false;
                }
                return true;
            });

            if ($targetsToLock->isEmpty()) {
                return back()->with('error', 'Không có tài khoản nào phù hợp để khoá.');
            }

            $lockedUsernames = [];
            $failedGameUsers = [];

            foreach ($targetsToLock as $target) {
                $oldPlainPassword = $target->plain_password;
                $preLockPass = $target->pre_lock_plain_password ?: $oldPlainPassword;
                $randomPassword = Str::lower(Str::random(4)) . rand(1000, 9999) . Str::lower(Str::random(2));
                $targetGameSynced = false;
                $targetGameResponse = null;

                // Đổi mật khẩu trong game sang mật khẩu ngẫu nhiên
                if (! empty($target->username)) {
                    try {
                        $gameResult = $gameApi->changePassword($target->username, $randomPassword);
                        $targetGameSynced = (bool) ($gameResult['ok'] ?? false);
                        $targetGameResponse = $gameResult['message'] ?? null;
                        if (! $gameResult['ok']) {
                            Log::warning("Khoá tài khoản: Đổi mật khẩu game cho {$target->username} thất bại: " . ($gameResult['message'] ?? ''));
                            $failedGameUsers[] = "{$target->username} (" . ($gameResult['message'] ?? 'lỗi API') . ")";
                        } else {
                            $target->markGameSynced();
                        }
                    } catch (\Throwable $e) {
                        Log::error("Khoá tài khoản: Lỗi kết nối game API khi đổi pass cho {$target->username}: " . $e->getMessage());
                        $failedGameUsers[] = "{$target->username} (" . $e->getMessage() . ")";
                        $targetGameResponse = $e->getMessage();
                    }
                }

                // 2. Lưu mật khẩu mới trên web
                $target->forceFill([
                    'status'                  => 'locked',
                    'password'                => Hash::make($randomPassword),
                    'plain_password'          => $randomPassword,
                    'pre_lock_plain_password' => $preLockPass,
                ])->save();

                // Ghi lịch sử thay đổi mật khẩu
                try {
                    UserPasswordHistory::create([
                        'user_id'       => $target->id,
                        'action'        => UserPasswordHistory::ACTION_LOCK_RANDOM,
                        'old_password'  => $oldPlainPassword,
                        'new_password'  => $randomPassword,
                        'actor_type'    => 'admin',
                        'actor_id'      => $admin->id,
                        'actor_name'    => $admin->name ?? $admin->email,
                        'ip'            => $request->ip(),
                        'user_agent'    => mb_substr((string) $request->userAgent(), 0, 512),
                        'game_synced'   => $targetGameSynced,
                        'game_response' => $targetGameResponse,
                        'note'          => $phone !== ''
                            ? "Khoá tài khoản theo SĐT chung ({$phone}): lưu pass cũ & đổi mật khẩu ngẫu nhiên trên web và game"
                            : 'Khoá tài khoản: lưu pass cũ & tự động đổi mật khẩu ngẫu nhiên trên web và game',
                    ]);
                } catch (\Throwable $e) {
                    Log::warning("Khoá tài khoản: Không ghi được lịch sử mật khẩu cho {$target->username}: " . $e->getMessage());
                }

                // Huỷ session web của tài khoản này
                try {
                    DB::table('sessions')->where('user_id', $target->id)->delete();
                } catch (\Throwable $e) {
                    Log::warning("Khoá tài khoản: Huỷ session web cho {$target->username} thất bại: " . $e->getMessage());
                }

                $lockedUsernames[] = $target->username;
            }

            if (count($lockedUsernames) > 1) {
                $msg = "Đã khoá " . count($lockedUsernames) . " tài khoản chung SĐT {$phone} (" . implode(', ', $lockedUsernames) . "), lưu lại mật khẩu cũ và tự động đổi mật khẩu ngẫu nhiên mới trên cả web & game.";
            } else {
                $msg = "Đã khoá tài khoản " . implode(', ', $lockedUsernames) . ", lưu lại mật khẩu cũ và tự động đổi mật khẩu ngẫu nhiên mới (cả web & game).";
            }

            if (! empty($failedGameUsers)) {
                $msg .= " (Lưu ý: API game chưa đổi được pass cho: " . implode(', ', $failedGameUsers) . ")";
            }
        } else {
            // 2. KHI MỞ KHOÁ: Chỉ mở khoá DUY NHẤT tài khoản được chọn ($user)
            $oldPlainPassword = $user->plain_password;
            $restorePassword = $user->pre_lock_plain_password;
            $failedGamePass = false;
            $gameSynced = false;
            $gameResponse = null;

            if (! empty($restorePassword)) {
                // Đổi mật khẩu trong game về mật khẩu cũ
                if (! empty($user->username)) {
                    try {
                        $gameResult = $gameApi->changePassword($user->username, $restorePassword);
                        $gameSynced = (bool) ($gameResult['ok'] ?? false);
                        $gameResponse = $gameResult['message'] ?? null;
                        if (! $gameResult['ok']) {
                            Log::warning("Mở khoá tài khoản: Khôi phục mật khẩu game cho {$user->username} thất bại: " . ($gameResult['message'] ?? ''));
                            $failedGamePass = true;
                        } else {
                            $user->markGameSynced();
                        }
                    } catch (\Throwable $e) {
                        Log::error("Mở khoá tài khoản: Lỗi kết nối game API khi khôi phục pass cho {$user->username}: " . $e->getMessage());
                        $failedGamePass = true;
                        $gameResponse = $e->getMessage();
                    }
                }

                // Cập nhật mật khẩu trên web về mật khẩu cũ và xoá cờ pre_lock_plain_password
                $user->forceFill([
                    'status'                  => 'active',
                    'password'                => Hash::make($restorePassword),
                    'plain_password'          => $restorePassword,
                    'pre_lock_plain_password' => null,
                ])->save();

                // Ghi lịch sử khôi phục mật khẩu
                try {
                    UserPasswordHistory::create([
                        'user_id'       => $user->id,
                        'action'        => UserPasswordHistory::ACTION_UNLOCK_RESTORE,
                        'old_password'  => $oldPlainPassword,
                        'new_password'  => $restorePassword,
                        'actor_type'    => 'admin',
                        'actor_id'      => $admin->id,
                        'actor_name'    => $admin->name ?? $admin->email,
                        'ip'            => $request->ip(),
                        'user_agent'    => mb_substr((string) $request->userAgent(), 0, 512),
                        'game_synced'   => $gameSynced,
                        'game_response' => $gameResponse,
                        'note'          => 'Mở khoá tài khoản: tự động khôi phục mật khẩu cũ trước khi khoá trên web và game (chỉ mở riêng tài khoản này)',
                    ]);
                } catch (\Throwable $e) {
                    Log::warning("Mở khoá tài khoản: Không ghi được lịch sử mật khẩu cho {$user->username}: " . $e->getMessage());
                }

                $msg = "Đã mở khoá tài khoản {$user->username} và tự động khôi phục mật khẩu cũ trước khi khoá (cả web & game).";
            } else {
                // Không có mật khẩu cũ trước khi khoá (user cũ) -> mở khoá trạng thái và giữ pass hiện tại
                $user->forceFill([
                    'status' => 'active',
                ])->save();

                $msg = "Đã mở khoá tài khoản {$user->username}. (Tài khoản này không có mật khẩu cũ lưu trước đó nên giữ nguyên mật khẩu hiện tại).";
            }

            if (! empty($user->phone)) {
                $msg .= " Lưu ý: Hệ thống chỉ mở khoá riêng tài khoản này, các tài khoản khác chung SĐT (nếu có) vẫn giữ nguyên trạng thái.";
            }

            if ($failedGamePass) {
                $msg .= " (Cảnh báo: API game chưa khôi phục được pass cho tài khoản này: {$gameResponse})";
            }
        }

        return back()->with('status', $msg);
    }

    /**
     * Admin đặt lại mật khẩu cho user — đổi cả trong game lẫn trên web.
     *
     * Khác trang đổi mật khẩu phía người chơi: admin không phải nhập mật khẩu cũ.
     * Chỉ báo thành công khi CẢ hai bên cùng đổi xong.
     */
    public function changePassword(Request $request, User $user, GameApiService $gameApi): RedirectResponse|JsonResponse
    {
        // Chặn Support đổi mật khẩu tài khoản cấp Admin
        if ($user->role === 'admin' && $request->user('admin')->isSupport()) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Tài khoản này ở cấp độ Admin. Support không thể đổi mật khẩu.'], 403);
            }
            return back()->with('error', 'Tài khoản này ở cấp độ Admin. Support không thể đổi mật khẩu.');
        }

        $validator = validator($request->all(), [
            'password' => ['required', 'string', 'min:6', 'max:32'],
        ], [
            'password.required' => 'Vui lòng nhập mật khẩu mới.',
            'password.min'      => 'Mật khẩu tối thiểu 6 ký tự.',
            'password.max'      => 'Mật khẩu tối đa 32 ký tự.',
        ]);

        if ($validator->fails()) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
            }
            return back()->withErrors($validator)->withInput();
        }

        if (empty($user->username)) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Tài khoản này chưa có tên đăng nhập game, không thể đổi mật khẩu.'], 422);
            }
            return back()->with('error', 'Tài khoản này chưa có tên đăng nhập game, không thể đổi mật khẩu.');
        }

        // 1. Đổi trong game TRƯỚC — thất bại thì giữ nguyên mật khẩu web,
        //    tránh cảnh web một mật khẩu còn game một mật khẩu khác.
        //    User đăng ký trước khi có API game có thể chưa có tài khoản trong game:
        //    kiểm tra trước, chưa có thì TẠO MỚI bằng mật khẩu này thay vì đổi.
        $check = $gameApi->checkExists($user->username);
        if (! $check['ok']) {
            $msg = 'Không kiểm tra được tài khoản game: ' . $check['message'];
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $createdInGame = false;
        if ($check['exists']) {
            $result = $gameApi->changePassword($user->username, $request->input('password'));
        } else {
            $result = $gameApi->createAccount($user->username, $request->input('password'));
            $createdInGame = $result['ok'];
        }

        if (! $result['ok']) {
            $msg = 'Đổi mật khẩu thất bại: ' . $result['message'];
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $oldPlainPassword = $user->plain_password;
        $newPlainPassword = $request->input('password');

        // 2. Game đã đổi xong thì mới ghi mật khẩu mới xuống web.
        try {
            $user->forceFill([
                'password'       => Hash::make($newPlainPassword),
                'plain_password' => $newPlainPassword,
                'game_synced_at' => $user->game_synced_at ?? now(),
            ])->save();
        } catch (\Throwable $e) {
            Log::error('admin changePassword: đã đổi trong game nhưng lỗi khi lưu web — ' . $e->getMessage());
            $msg = 'Mật khẩu trong game đã đổi nhưng chưa lưu được trên web, vui lòng thử lại.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 500);
            }
            return back()->with('error', $msg);
        }

        // Ghi lịch sử đổi mật khẩu
        try {
            UserPasswordHistory::create([
                'user_id'       => $user->id,
                'action'        => UserPasswordHistory::ACTION_ADMIN_CHANGE,
                'old_password'  => $oldPlainPassword,
                'new_password'  => $newPlainPassword,
                'actor_type'    => 'admin',
                'actor_id'      => $request->user('admin')?->id,
                'actor_name'    => $request->user('admin')?->name ?? $request->user('admin')?->email,
                'ip'            => $request->ip(),
                'user_agent'    => mb_substr((string) $request->userAgent(), 0, 512),
                'game_synced'   => true,
                'game_response' => $result['message'] ?? null,
                'note'          => $createdInGame ? 'Tạo mới tài khoản game và lưu mật khẩu trên web' : 'Admin đặt lại mật khẩu (web & game)',
            ]);
        } catch (\Throwable $e) {
            Log::warning('UserController@changePassword: Không ghi được lịch sử mật khẩu: ' . $e->getMessage());
        }

        $successMsg = $createdInGame
            ? "Tài khoản {$user->username} chưa có trong game — đã tạo mới trong game và lưu mật khẩu trên web."
            : "Đã đổi mật khẩu tài khoản {$user->username} (cả web và trong game).";

        if ($request->wantsJson()) {
            return response()->json([
                'success'        => true,
                'message'        => $successMsg,
                'plain_password' => $request->input('password'),
            ]);
        }

        return back()->with('status', $successMsg);
    }

    /**
     * Tạo tài khoản game cho user đã có trên web nhưng chưa có trong game
     * (đăng ký trước khi có API game). Dùng mật khẩu rõ đã lưu (plain_password)
     * nên mật khẩu game = mật khẩu web, user không cần làm gì thêm.
     */
    public function createGameAccount(Request $request, User $user, GameApiService $gameApi): RedirectResponse
    {
        // Chặn Support thao tác với tài khoản cấp Admin
        if ($user->role === 'admin' && $request->user('admin')->isSupport()) {
            return back()->with('error', 'Tài khoản này ở cấp độ Admin. Support không thể thao tác.');
        }

        if (empty($user->username)) {
            return back()->with('error', 'Tài khoản này chưa có tên đăng nhập game.');
        }

        if ((string) $user->plain_password === '') {
            return back()->with('error', 'Chưa lưu mật khẩu rõ của tài khoản này. Hãy dùng "Đổi mật khẩu" bên dưới: thao tác đó sẽ tạo/đồng bộ trong game và lưu lại mật khẩu.');
        }

        $check = $gameApi->checkExists($user->username);
        if (! $check['ok']) {
            return back()->with('error', 'Không kiểm tra được tài khoản game: ' . $check['message']);
        }
        if ($check['exists']) {
            $user->markGameSynced();

            return back()->with('status', "Tài khoản {$user->username} đã có sẵn trong game — đã đánh dấu, không tạo lại.");
        }

        $result = $gameApi->createAccount($user->username, $user->plain_password);
        if (! $result['ok']) {
            return back()->with('error', 'Tạo tài khoản game thất bại: ' . $result['message']);
        }

        $user->markGameSynced();
        Log::info("admin createGameAccount: đã tạo tài khoản game cho user #{$user->id} ({$user->username})");

        return back()->with('status', "Đã tạo tài khoản game {$user->username} với mật khẩu đang lưu trên web.");
    }
}
