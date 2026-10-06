<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AgencyReportService;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Báo cáo doanh thu đại lý: số liệu lấy từ API báo cáo của cổng đại lý
 * (volam-laravel-agency-v2) — KPoint đã nạp / thu hồi / dùng đổi KNB, KNB đã nạp
 * vào game, số dư ví. Ngày tính theo giờ Việt Nam, tối đa 92 ngày mỗi lần.
 */
class AgencyReportController extends Controller
{
    private const TZ = 'Asia/Ho_Chi_Minh';

    public function index(Request $request, AgencyReportService $reports): View
    {
        $today = CarbonImmutable::now(self::TZ)->startOfDay();

        $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:' . $today->format('Y-m-d')],
            'agency' => ['nullable', 'string', 'max:40'],
            'game' => ['nullable', 'string', 'max:32', 'regex:/^[A-Za-z0-9_-]+$/'],
        ], [
            'to.before_or_equal' => 'Không xem được ngày trong tương lai.',
        ]);

        // Mặc định: 30 ngày gần nhất.
        $to = $request->filled('to') ? CarbonImmutable::createFromFormat('Y-m-d', $request->input('to'), self::TZ)->startOfDay() : $today;
        $from = $request->filled('from') ? CarbonImmutable::createFromFormat('Y-m-d', $request->input('from'), self::TZ)->startOfDay() : $to->subDays(29);

        if ($from->diffInDays($to) + 1 > AgencyReportService::MAX_DAYS) {
            $from = $to->subDays(AgencyReportService::MAX_DAYS - 1);
            session()->now('error', 'Mỗi lần chỉ xem được tối đa ' . AgencyReportService::MAX_DAYS . ' ngày — đã rút ngắn khoảng thời gian.');
        }

        $agency = $request->input('agency') ?: null;
        $game = $request->filled('game') ? strtoupper($request->input('game')) : null;

        $result = $reports->daily($from->format('Y-m-d'), $to->format('Y-m-d'), $agency, $game);
        $data = $result['data'];

        return view('admin.agency-reports.index', [
            'from' => $from,
            'to' => $to,
            'today' => $today,
            'agency' => $agency,
            'game' => $game,
            'error' => $result['ok'] ? null : $result['message'],
            'data' => $data,
            'byDay' => $data ? $this->byDay($data['rows'] ?? [], $from, $to) : [],
            'byAgency' => $data ? $this->byAgency($data['rows'] ?? [], $data['closing_balances'] ?? []) : [],
            'agencies' => $reports->knownAgencies(),
            'games' => $reports->knownGames(),
        ]);
    }

    /**
     * Gộp các dòng (ngày, đại lý) theo ngày, điền 0 cho ngày không phát sinh — cho biểu đồ.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, array{credited_net: int, vnpay: int, manual: int, consumed: int, knb: int}>
     */
    private function byDay(array $rows, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $days = [];
        foreach (CarbonPeriod::create($from, $to) as $day) {
            $days[$day->format('Y-m-d')] = ['credited_net' => 0, 'vnpay' => 0, 'manual' => 0, 'consumed' => 0, 'knb' => 0];
        }

        foreach ($rows as $row) {
            if (! isset($days[$row['date']])) {
                continue;
            }
            $d = &$days[$row['date']];
            $d['credited_net'] += $row['kpoint']['credited_net'] ?? 0;
            $d['vnpay'] += $row['kpoint']['vnpay_funding']['amount'] ?? 0;
            $d['manual'] += $row['kpoint']['manual_credit']['amount'] ?? 0;
            $d['consumed'] += $row['kpoint']['exchange_consumed']['amount'] ?? 0;
            $d['knb'] += $row['knb']['knb_amount'] ?? 0;
            unset($d);
        }

        return $days;
    }

    /**
     * Cộng dồn theo đại lý trong khoảng + số dư cuối khoảng. Đại lý không phát
     * sinh vẫn có mặt (lấy từ closing_balances) để thấy số dư.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, array<string, mixed>>  $balances
     * @return array<int, array<string, mixed>>
     */
    private function byAgency(array $rows, array $balances): array
    {
        $empty = ['manual' => 0, 'vnpay' => 0, 'reversal' => 0, 'correction' => 0, 'credited_net' => 0, 'consumed' => 0, 'knb_count' => 0, 'knb' => 0, 'available' => 0, 'reserved' => 0];

        $agencies = [];
        foreach ($balances as $b) {
            $agencies[$b['code']] = ['code' => $b['code'], 'name' => $b['name'], 'available' => $b['available'], 'reserved' => $b['reserved']] + $empty;
        }

        foreach ($rows as $row) {
            $code = $row['agency']['code'];
            $a = $agencies[$code] ?? (['code' => $code, 'name' => $row['agency']['name']] + $empty);
            $k = $row['kpoint'];
            $a['manual'] += $k['manual_credit']['amount'];
            $a['vnpay'] += $k['vnpay_funding']['amount'];
            $a['reversal'] += $k['reversal']['amount'];
            $a['correction'] += $k['correction']['amount'];
            $a['credited_net'] += $k['credited_net'];
            $a['consumed'] += $k['exchange_consumed']['amount'];
            $a['knb_count'] += $row['knb']['count'];
            $a['knb'] += $row['knb']['knb_amount'];
            $agencies[$code] = $a;
        }

        // Đại lý có phát sinh nhiều nhất lên đầu; không phát sinh xếp theo mã.
        return collect($agencies)
            ->sortBy([['credited_net', 'desc'], ['consumed', 'desc'], ['code', 'asc']])
            ->values()
            ->all();
    }
}
