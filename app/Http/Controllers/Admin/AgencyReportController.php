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
 * vào game, số dư ví, tổng doanh thu VND.
 * Mặc định loại trừ các tài khoản test, chỉ tính các đại lý chính thức.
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

        $filteredRows = [];
        $filteredBalances = [];
        $totalVnd = 0;

        if ($data) {
            $rawRows = $data['rows'] ?? [];
            $rawBalances = $data['closing_balances'] ?? [];

            // Nếu lọc 1 đại lý cụ thể: chỉ lấy đại lý đó.
            // Nếu chọn "Tất cả đại lý": tự động lấy toàn bộ trừ các tài khoản trong danh sách loại trừ.
            if ($agency) {
                $agencyLower = mb_strtolower(trim($agency));
                $filteredRows = array_values(array_filter($rawRows, fn ($r) => mb_strtolower(trim($r['agency']['code'] ?? '')) === $agencyLower));
                $filteredBalances = array_values(array_filter($rawBalances, fn ($b) => mb_strtolower(trim($b['code'] ?? '')) === $agencyLower));
            } else {
                $filteredRows = array_values(array_filter($rawRows, fn ($r) => $reports->isOfficialAgency($r['agency']['code'] ?? '')));
                $filteredBalances = array_values(array_filter($rawBalances, fn ($b) => $reports->isOfficialAgency($b['code'] ?? '')));
            }

            // Tính toán lại totals dựa trên các dòng đã lọc
            $totals = $this->calculateTotals($filteredRows, $filteredBalances);
            $totalVnd = (int) ($totals['knb']['knb_amount'] ?? 0) * 1000;

            $data['rows'] = $filteredRows;
            $data['closing_balances'] = $filteredBalances;
            $data['totals'] = $totals;
        }

        // Lọc danh sách đại lý trong dropdown: bỏ qua các tài khoản bị loại trừ
        $dropdownAgencies = collect($reports->knownAgencies())
            ->filter(fn ($a) => $reports->isOfficialAgency($a['code'] ?? ''))
            ->values()
            ->all();

        if (empty($dropdownAgencies) && ! empty($filteredBalances)) {
            $dropdownAgencies = array_values(array_map(
                fn ($b) => ['code' => (string) ($b['code'] ?? ''), 'name' => (string) ($b['name'] ?? $b['code'] ?? '')],
                $filteredBalances
            ));
        }

        $officialAgencies = array_values(array_filter(array_map(fn ($a) => $a['code'] ?? '', $dropdownAgencies)));

        return view('admin.agency-reports.index', [
            'from' => $from,
            'to' => $to,
            'today' => $today,
            'agency' => $agency,
            'game' => $game,
            'error' => $result['ok'] ? null : $result['message'],
            'data' => $data,
            'totalVnd' => $totalVnd,
            'officialAgencies' => $officialAgencies,
            'byDay' => $data ? $this->byDay($filteredRows, $from, $to) : [],
            'byAgency' => $data ? $this->byAgency($filteredRows, $filteredBalances) : [],
            'agencies' => $dropdownAgencies,
            'games' => $reports->knownGames(),
        ]);
    }

    /**
     * Tính toán tổng hợp từ danh sách dòng và số dư đã lọc.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, array<string, mixed>>  $balances
     * @return array<string, mixed>
     */
    private function calculateTotals(array $rows, array $balances): array
    {
        $vnpayAmount = 0;
        $vnpayCount = 0;
        $manualAmount = 0;
        $manualCount = 0;
        $reversalAmount = 0;
        $reversalCount = 0;
        $correctionAmount = 0;
        $correctionCount = 0;
        $consumedAmount = 0;
        $consumedCount = 0;

        $knbAmount = 0;
        $knbCount = 0;
        $kpointAmount = 0;
        $byGame = [];

        foreach ($rows as $row) {
            $k = $row['kpoint'] ?? [];
            $vnpayAmount += (int) ($k['vnpay_funding']['amount'] ?? 0);
            $vnpayCount += (int) ($k['vnpay_funding']['count'] ?? 0);
            $manualAmount += (int) ($k['manual_credit']['amount'] ?? 0);
            $manualCount += (int) ($k['manual_credit']['count'] ?? 0);
            $reversalAmount += (int) ($k['reversal']['amount'] ?? 0);
            $reversalCount += (int) ($k['reversal']['count'] ?? 0);
            $correctionAmount += (int) ($k['correction']['amount'] ?? 0);
            $correctionCount += (int) ($k['correction']['count'] ?? 0);
            $consumedAmount += (int) ($k['exchange_consumed']['amount'] ?? 0);
            $consumedCount += (int) ($k['exchange_consumed']['count'] ?? 0);

            $knb = $row['knb'] ?? [];
            $knbAmount += (int) ($knb['knb_amount'] ?? 0);
            $knbCount += (int) ($knb['count'] ?? 0);
            $kpointAmount += (int) ($knb['kpoint_amount'] ?? 0);

            foreach ($knb['by_game'] ?? [] as $g) {
                $gc = $g['game_code'] ?? 'TTTH';
                if (! isset($byGame[$gc])) {
                    $byGame[$gc] = ['game_code' => $gc, 'count' => 0, 'knb_amount' => 0, 'kpoint_amount' => 0];
                }
                $byGame[$gc]['count'] += (int) ($g['count'] ?? 0);
                $byGame[$gc]['knb_amount'] += (int) ($g['knb_amount'] ?? 0);
                $byGame[$gc]['kpoint_amount'] += (int) ($g['kpoint_amount'] ?? 0);
            }
        }

        $creditedNet = $manualAmount + $vnpayAmount - $reversalAmount;

        $availableClose = 0;
        $reservedClose = 0;
        $availableOpen = 0;
        $reservedOpen = 0;
        foreach ($balances as $b) {
            $availableClose += (int) ($b['available'] ?? 0);
            $reservedClose += (int) ($b['reserved'] ?? 0);
        }

        if (empty($byGame) && $knbAmount > 0) {
            $byGame['TTTH'] = [
                'game_code' => 'TTTH',
                'count' => $knbCount,
                'knb_amount' => $knbAmount,
                'kpoint_amount' => $kpointAmount,
            ];
        }

        return [
            'kpoint' => [
                'vnpay_funding' => ['amount' => $vnpayAmount, 'count' => $vnpayCount],
                'manual_credit' => ['amount' => $manualAmount, 'count' => $manualCount],
                'reversal' => ['amount' => $reversalAmount, 'count' => $reversalCount],
                'correction' => ['amount' => $correctionAmount, 'count' => $correctionCount],
                'exchange_consumed' => ['amount' => $consumedAmount, 'count' => $consumedCount],
                'credited_net' => $creditedNet,
            ],
            'knb' => [
                'count' => $knbCount,
                'knb_amount' => $knbAmount,
                'kpoint_amount' => $kpointAmount,
                'by_game' => array_values($byGame),
            ],
            'balance' => [
                'available_open' => $availableOpen,
                'available_close' => $availableClose,
                'reserved_open' => $reservedOpen,
                'reserved_close' => $reservedClose,
            ],
        ];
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
            ->sortBy([['knb', 'desc'], ['credited_net', 'desc'], ['consumed', 'desc'], ['code', 'asc']])
            ->values()
            ->all();
    }
}

