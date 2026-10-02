<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Báo cáo doanh thu nạp theo ngày/tháng/khoảng thời gian tự chọn.
 * Chỉ tính giao dịch status=completed.
 */
class ReportController extends Controller
{
    /**
     * Trang báo cáo: preset hôm nay / 7 ngày / tháng này, hoặc khoảng tự chọn.
     */
    public function index(Request $request): View
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        // Mặc định: 30 ngày gần nhất.
        $from = $request->filled('from') ? $request->date('from')->startOfDay() : now()->subDays(29)->startOfDay();
        $to = $request->filled('to') ? $request->date('to')->endOfDay() : now()->endOfDay();

        $base = Deposit::query()
            ->where('status', 'completed')
            ->whereBetween('created_at', [$from, $to]);

        // Doanh thu theo ngày cho biểu đồ (line chart) — không tính CTV.
        $daily = (clone $base)
            ->where('method', '!=', 'ctv')
            ->selectRaw('DATE(created_at) as day, SUM(amount) as total_vnd, SUM(amount_received) as total_xu, COUNT(*) as total_count')
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        // Phân rã theo phương thức nạp cho bảng tổng hợp:
        // Doanh thu VND của CTV tính là 0 để không cộng vào tổng doanh thu thực tế.
        $byMethod = (clone $base)
            ->selectRaw('method, SUM(CASE WHEN method = \'ctv\' THEN 0 ELSE amount END) as total_vnd, SUM(amount_received) as total_xu, COUNT(*) as total_count')
            ->groupBy('method')
            ->orderByDesc('total_vnd')
            ->get();

        return view('admin.reports.index', [
            'from' => $from,
            'to' => $to,
            'daily' => $daily,
            'byMethod' => $byMethod,
            'totalVnd' => (int) $daily->sum('total_vnd'),
            'totalXu' => (int) $byMethod->sum('total_xu'),
            'totalCount' => (int) $byMethod->sum('total_count'),
            'methodLabels' => Deposit::METHODS,
        ]);
    }
}
