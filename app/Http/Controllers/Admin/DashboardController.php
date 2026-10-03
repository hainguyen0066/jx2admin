<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Trang tổng quan admin: thống kê chi tiết số account tạo mới, doanh thu & biểu đồ xu hướng theo ngày / tháng.
 */
class DashboardController extends Controller
{
    /**
     * Hiển thị dashboard quản trị.
     */
    public function index(Request $request): View|\Illuminate\Http\RedirectResponse
    {
        // Support không được xem báo cáo tổng hợp / dashboard tài chính
        if ($request->user('admin')?->isSupport()) {
            return redirect()->route('admin.users.index');
        }

        $today = today();
        $yesterday = today()->subDay();
        $sevenDaysAgo = now()->subDays(6)->startOfDay();
        $startOfMonth = now()->startOfMonth();

        // 1. Thống kê Account tạo mới (KPI Cards)
        $userQuery = User::query()->where('role', 'user');
        $todayUsers = (clone $userQuery)->whereDate('created_at', $today)->count();
        $yesterdayUsers = (clone $userQuery)->whereDate('created_at', $yesterday)->count();
        $last7DaysUsers = (clone $userQuery)->where('created_at', '>=', $sevenDaysAgo)->count();
        $thisMonthUsers = (clone $userQuery)->where('created_at', '>=', $startOfMonth)->count();
        $totalUsers = (clone $userQuery)->count();

        // 2. Thống kê Doanh thu (KPI Cards) - Không tính phương thức CTV
        $completedDepositQuery = Deposit::query()->where('status', 'completed')->where('method', '!=', 'ctv');
        $todayRevenue = (clone $completedDepositQuery)->whereDate('created_at', $today)->sum('amount');
        $yesterdayRevenue = (clone $completedDepositQuery)->whereDate('created_at', $yesterday)->sum('amount');
        $last7DaysRevenue = (clone $completedDepositQuery)->where('created_at', '>=', $sevenDaysAgo)->sum('amount');
        $thisMonthRevenue = (clone $completedDepositQuery)->where('created_at', '>=', $startOfMonth)->sum('amount');
        $totalRevenue = (clone $completedDepositQuery)->sum('amount');

        // Thống kê KPoint tương ứng đã phát hành
        $pointExpr = DB::raw('CASE WHEN amount_received > 0 THEN amount_received ELSE FLOOR(amount * 9 / 1000) END');
        $todayPoints = (int) (clone $completedDepositQuery)->whereDate('created_at', $today)->sum($pointExpr);
        $yesterdayPoints = (int) (clone $completedDepositQuery)->whereDate('created_at', $yesterday)->sum($pointExpr);
        $last7DaysPoints = (int) (clone $completedDepositQuery)->where('created_at', '>=', $sevenDaysAgo)->sum($pointExpr);
        $thisMonthPoints = (int) (clone $completedDepositQuery)->where('created_at', '>=', $startOfMonth)->sum($pointExpr);
        $totalPoints = (int) (clone $completedDepositQuery)->sum($pointExpr);

        $todayDepositsCount = (clone $completedDepositQuery)->whereDate('created_at', $today)->count();
        $thisMonthDepositsCount = (clone $completedDepositQuery)->where('created_at', '>=', $startOfMonth)->count();
        $totalDepositsCount = (clone $completedDepositQuery)->count();

        // 3. Bài viết & Ghim
        $totalPosts = Post::query()->count();
        $pinnedPosts = Post::query()->where('is_pinned', true)->count();

        // 4. Dữ liệu biểu đồ TẤT CẢ CÁC NGÀY TRONG THÁNG (vd: 30 ngày của Tháng 9)
        $selectedMonth = (string) $request->query('month', now()->format('Y-m'));
        try {
            $targetMonthDate = Carbon::createFromFormat('Y-m', $selectedMonth)->startOfMonth();
        } catch (\Throwable $e) {
            $targetMonthDate = now()->startOfMonth();
            $selectedMonth = now()->format('Y-m');
        }

        $monthStart = $targetMonthDate->copy()->startOfMonth();
        $monthEnd = $targetMonthDate->copy()->endOfMonth();
        $daysInMonth = (int) $targetMonthDate->daysInMonth;

        $dailyRevenuesInMonth = Deposit::query()
            ->where('status', 'completed')
            ->where('method', '!=', 'ctv')
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->selectRaw('DATE(created_at) as date, SUM(amount) as total')
            ->groupBy('date')
            ->pluck('total', 'date');

        $dailyUsersInMonth = User::query()
            ->where('role', 'user')
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->selectRaw('DATE(created_at) as date, COUNT(*) as total')
            ->groupBy('date')
            ->pluck('total', 'date');

        $chartMonthDaysLabels = [];
        $chartMonthDaysRevenue = [];
        $chartMonthDaysUsers = [];

        for ($d = 1; $d <= $daysInMonth; $d++) {
            $currentDay = $monthStart->copy()->day($d);
            $dateKey = $currentDay->format('Y-m-d');
            $chartMonthDaysLabels[] = $currentDay->format('d/m');
            $chartMonthDaysRevenue[] = (int) ($dailyRevenuesInMonth[$dateKey] ?? 0);
            $chartMonthDaysUsers[] = (int) ($dailyUsersInMonth[$dateKey] ?? 0);
        }

        $selectedMonthRevenue = (int) $dailyRevenuesInMonth->sum();
        $selectedMonthPoints = (int) (clone $completedDepositQuery)->whereBetween('created_at', [$monthStart, $monthEnd])->sum($pointExpr);
        $selectedMonthUsers = (int) $dailyUsersInMonth->sum();

        // Danh sách các tháng để chọn lọc trong dropdown (12 tháng gần nhất)
        $availableMonths = [];
        for ($i = 0; $i < 12; $i++) {
            $m = now()->subMonths($i);
            $val = $m->format('Y-m');
            $availableMonths[$val] = 'Tháng ' . $m->format('m/Y') . ($i === 0 ? ' (Hiện tại)' : '');
        }

        // 5. Dữ liệu biểu đồ 14 NGÀY QUA (tuỳ chọn chuyển đổi)
        $startDate14 = now()->subDays(13)->startOfDay();
        $endDate14 = now()->endOfDay();

        $dailyRevenues14 = Deposit::query()
            ->where('status', 'completed')
            ->where('method', '!=', 'ctv')
            ->whereBetween('created_at', [$startDate14, $endDate14])
            ->selectRaw('DATE(created_at) as date, SUM(amount) as total')
            ->groupBy('date')
            ->pluck('total', 'date');

        $dailyUsers14 = User::query()
            ->where('role', 'user')
            ->whereBetween('created_at', [$startDate14, $endDate14])
            ->selectRaw('DATE(created_at) as date, COUNT(*) as total')
            ->groupBy('date')
            ->pluck('total', 'date');

        $chartDailyLabels = [];
        $chartDailyRevenue = [];
        $chartDailyUsers = [];

        for ($i = 13; $i >= 0; $i--) {
            $d = now()->subDays($i)->format('Y-m-d');
            $chartDailyLabels[] = now()->subDays($i)->format('d/m');
            $chartDailyRevenue[] = (int) ($dailyRevenues14[$d] ?? 0);
            $chartDailyUsers[] = (int) ($dailyUsers14[$d] ?? 0);
        }

        // 6. Dữ liệu biểu đồ 12 THÁNG QUA (tổng hợp cả năm)
        $yearStart = now()->subMonths(11)->startOfMonth();
        $monthFormat = \Illuminate\Support\Facades\DB::getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', created_at)"
            : 'DATE_FORMAT(created_at, "%Y-%m")';

        $monthlyRevenues = Deposit::query()
            ->where('status', 'completed')
            ->where('method', '!=', 'ctv')
            ->where('created_at', '>=', $yearStart)
            ->selectRaw("{$monthFormat} as m, SUM(amount) as total")
            ->groupBy('m')
            ->pluck('total', 'm');

        $monthlyUsers = User::query()
            ->where('role', 'user')
            ->where('created_at', '>=', $yearStart)
            ->selectRaw("{$monthFormat} as m, COUNT(*) as total")
            ->groupBy('m')
            ->pluck('total', 'm');

        $chartMonthLabels = [];
        $chartMonthRevenue = [];
        $chartMonthUsers = [];

        for ($i = 11; $i >= 0; $i--) {
            $dt = now()->subMonths($i);
            $key = $dt->format('Y-m');
            $chartMonthLabels[] = 'T' . $dt->format('m/y');
            $chartMonthRevenue[] = (int) ($monthlyRevenues[$key] ?? 0);
            $chartMonthUsers[] = (int) ($monthlyUsers[$key] ?? 0);
        }

        // 7. Danh sách tài khoản mới nhất & Giao dịch mới nhất
        $latestUsers = User::query()
            ->where('role', 'user')
            ->latest()
            ->limit(8)
            ->get();

        $latestDeposits = Deposit::query()
            ->with('user')
            ->latest()
            ->limit(8)
            ->get();

        return view('admin.dashboard', [
            // Account stats
            'todayUsers' => $todayUsers,
            'yesterdayUsers' => $yesterdayUsers,
            'last7DaysUsers' => $last7DaysUsers,
            'thisMonthUsers' => $thisMonthUsers,
            'totalUsers' => $totalUsers,

            // Revenue stats
            'todayRevenue' => $todayRevenue,
            'yesterdayRevenue' => $yesterdayRevenue,
            'last7DaysRevenue' => $last7DaysRevenue,
            'thisMonthRevenue' => $thisMonthRevenue,
            'totalRevenue' => $totalRevenue,
            'todayPoints' => $todayPoints,
            'yesterdayPoints' => $yesterdayPoints,
            'last7DaysPoints' => $last7DaysPoints,
            'thisMonthPoints' => $thisMonthPoints,
            'totalPoints' => $totalPoints,
            'todayDepositsCount' => $todayDepositsCount,
            'thisMonthDepositsCount' => $thisMonthDepositsCount,
            'totalDepositsCount' => $totalDepositsCount,

            // Post stats
            'totalPosts' => $totalPosts,
            'pinnedPosts' => $pinnedPosts,

            // Tháng đang chọn & các ngày trong tháng (vd: 30 ngày Tháng 9)
            'selectedMonth' => $selectedMonth,
            'targetMonthDate' => $targetMonthDate,
            'daysInMonth' => $daysInMonth,
            'availableMonths' => $availableMonths,
            'selectedMonthRevenue' => $selectedMonthRevenue,
            'selectedMonthPoints' => $selectedMonthPoints,
            'selectedMonthUsers' => $selectedMonthUsers,
            'chartMonthDaysLabels' => $chartMonthDaysLabels,
            'chartMonthDaysRevenue' => $chartMonthDaysRevenue,
            'chartMonthDaysUsers' => $chartMonthDaysUsers,

            // Chart data: 14 ngày
            'chartDailyLabels' => $chartDailyLabels,
            'chartDailyRevenue' => $chartDailyRevenue,
            'chartDailyUsers' => $chartDailyUsers,

            // Chart data: 12 tháng
            'chartMonthLabels' => $chartMonthLabels,
            'chartMonthRevenue' => $chartMonthRevenue,
            'chartMonthUsers' => $chartMonthUsers,

            // Latest records
            'latestUsers' => $latestUsers,
            'latestDeposits' => $latestDeposits,
        ]);
    }
}
