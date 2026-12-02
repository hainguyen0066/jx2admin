<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Services\AgencyReportService;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Báo cáo doanh thu nạp theo ngày/tháng/khoảng thời gian tự chọn.
 * Tổng hợp doanh thu từ Cổng nạp (Admin CP / VNPay) và Doanh thu Đại lý (KNB quy đổi x1.000đ).
 */
class ReportController extends Controller
{
    /**
     * Trang báo cáo: preset hôm nay / 7 ngày / tháng này, hoặc khoảng tự chọn.
     */
    public function index(Request $request, AgencyReportService $agencyReports): View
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

        // 1. Doanh thu từ Cổng nạp (VNPay, Momo, Ngân hàng... - trừ CTV)
        $vnpayVnd = (int) $daily->sum('total_vnd');

        // 2. Doanh thu từ Đại lý (Tổng KNB nạp vào game x 1.000 VNĐ)
        // Tự động tính tất cả đại lý trừ các tài khoản test/loại trừ (để CTV mới tự được cộng doanh thu).
        $byOfficialAgency = [];

        $agencyKnb = 0;
        $agencyVnd = 0;
        $agencyCount = 0;
        $agencyOk = false;
        $agencyError = null;
        $agencyDaily = [];

        if ($agencyReports->configured()) {
            $apiFrom = $from->format('Y-m-d');
            $apiTo = $to->isFuture() ? now()->format('Y-m-d') : $to->format('Y-m-d');

            if ($from->diffInDays($to) + 1 <= AgencyReportService::MAX_DAYS) {
                $result = $agencyReports->daily($apiFrom, $apiTo);
                if ($result['ok'] && isset($result['data'])) {
                    $agencyOk = true;

                    // Khởi tạo danh sách từ closing_balances (bỏ qua các tài khoản nằm trong danh sách loại trừ)
                    foreach ($result['data']['closing_balances'] ?? [] as $b) {
                        $code = trim((string) ($b['code'] ?? ''));
                        if (! $agencyReports->isOfficialAgency($code)) {
                            continue;
                        }
                        $key = mb_strtolower($code);
                        $byOfficialAgency[$key] = [
                            'code'  => $code,
                            'name'  => ! empty($b['name']) ? $b['name'] : $code,
                            'count' => 0,
                            'knb'   => 0,
                            'vnd'   => 0,
                        ];
                    }

                    // Chỉ lọc các dòng không nằm trong danh sách loại trừ
                    $rows = collect($result['data']['rows'] ?? [])
                        ->filter(fn ($row) => $agencyReports->isOfficialAgency($row['agency']['code'] ?? ''));

                    $agencyKnb = (int) $rows->sum(fn ($r) => (int) ($r['knb']['knb_amount'] ?? 0));
                    $agencyCount = (int) $rows->sum(fn ($r) => (int) ($r['knb']['count'] ?? 0));
                    $agencyVnd = $agencyKnb * 1000;

                    // Gom chi tiết từng đại lý và gom KNB theo ngày để vẽ biểu đồ
                    foreach ($rows as $row) {
                        $code = trim((string) ($row['agency']['code'] ?? ''));
                        $key = mb_strtolower($code);
                        if ($key !== '') {
                            if (! isset($byOfficialAgency[$key])) {
                                $byOfficialAgency[$key] = [
                                    'code'  => $code,
                                    'name'  => ! empty($row['agency']['name']) ? $row['agency']['name'] : $code,
                                    'count' => 0,
                                    'knb'   => 0,
                                    'vnd'   => 0,
                                ];
                            } elseif (! empty($row['agency']['name'])) {
                                $byOfficialAgency[$key]['name'] = $row['agency']['name'];
                            }

                            $knb = (int) ($row['knb']['knb_amount'] ?? 0);
                            $byOfficialAgency[$key]['knb'] += $knb;
                            $byOfficialAgency[$key]['count'] += (int) ($row['knb']['count'] ?? 0);
                            $byOfficialAgency[$key]['vnd'] += $knb * 1000;
                        }

                        $d = $row['date'] ?? null;
                        if ($d) {
                            $agencyDaily[$d] = ($agencyDaily[$d] ?? 0) + ((int) ($row['knb']['knb_amount'] ?? 0) * 1000);
                        }
                    }

                    uasort($byOfficialAgency, fn ($a, $b) => $b['vnd'] <=> $a['vnd']);
                } else {
                    $agencyError = $result['message'] ?: 'Không lấy được dữ liệu báo cáo đại lý.';
                }
            } else {
                $agencyError = 'Khoảng thời gian vượt quá ' . AgencyReportService::MAX_DAYS . ' ngày, chưa thể tải số liệu đại lý.';
            }
        } else {
            $agencyError = 'Chưa cấu hình API báo cáo đại lý.';
        }

        $officialAgencies = array_values(array_map(fn ($item) => $item['code'], $byOfficialAgency));

        // 3. Tổng doanh thu toàn hệ thống = Doanh thu Cổng nạp + Doanh thu Đại lý
        $totalRevenue = $vnpayVnd + $agencyVnd;

        // Chuẩn bị series dữ liệu cho biểu đồ kết hợp
        $chartData = $this->buildChartData($from, $to, $daily, $agencyDaily);

        return view('admin.reports.index', [
            'from' => $from,
            'to' => $to,
            'daily' => $daily,
            'byMethod' => $byMethod,
            'totalRevenue' => $totalRevenue,
            'vnpayVnd' => $vnpayVnd,
            'agencyVnd' => $agencyVnd,
            'agencyKnb' => $agencyKnb,
            'agencyCount' => $agencyCount,
            'agencyOk' => $agencyOk,
            'agencyError' => $agencyError,
            'officialAgencies' => $officialAgencies,
            'byOfficialAgency' => $byOfficialAgency,
            'chartData' => $chartData,
            'totalXu' => (int) $byMethod->sum('total_xu'),
            'totalCount' => (int) $byMethod->sum('total_count'),
            'methodLabels' => Deposit::METHODS,
        ]);
    }

    /**
     * Dựng chuỗi ngày liên tục và doanh thu tương ứng cho biểu đồ Chart.js.
     *
     * @param  \Illuminate\Database\Eloquent\Collection<int, mixed>  $daily
     * @param  array<string, int>  $agencyDaily
     * @return array{labels: array<int, string>, vnpay: array<int, int>, agency: array<int, int>, total: array<int, int>}
     */
    private function buildChartData(Carbon $from, Carbon $to, $daily, array $agencyDaily): array
    {
        $vnpayMap = $daily->pluck('total_vnd', 'day')->all();
        $labels = [];
        $vnpaySeries = [];
        $agencySeries = [];
        $totalSeries = [];

        $period = CarbonPeriod::create($from->copy()->startOfDay(), $to->copy()->startOfDay());
        foreach ($period as $date) {
            $d = $date->format('Y-m-d');
            $labels[] = $d;
            $v = (int) ($vnpayMap[$d] ?? 0);
            $a = (int) ($agencyDaily[$d] ?? 0);
            $vnpaySeries[] = $v;
            $agencySeries[] = $a;
            $totalSeries[] = $v + $a;
        }

        return [
            'labels' => $labels,
            'vnpay' => $vnpaySeries,
            'agency' => $agencySeries,
            'total' => $totalSeries,
        ];
    }
}

