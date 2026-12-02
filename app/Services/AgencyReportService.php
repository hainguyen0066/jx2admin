<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Gọi API báo cáo của cổng đại lý (volam-laravel-agency-v2, docs/REPORT_API.md):
 * GET /api/reports/v1/daily?from=&to=[&agency=][&game=] — chỉ đọc, Bearer token
 * tĩnh + IP của server admin phải nằm trong REPORT_API_ALLOWED_IPS bên đó.
 */
class AgencyReportService
{
    /** Danh sách đại lý / mã game đã thấy — để đổ vào ô lọc, kể cả khi đang lọc một đại lý. */
    private const AGENCIES_CACHE_KEY = 'agency_report.agencies';
    private const GAMES_CACHE_KEY = 'agency_report.games';
    private const ACCOUNTS_DOWN_CACHE_KEY = 'agency_report.accounts_down';

    /** Danh sách 3 đại lý chính thức mặc định (giữ tương thích ngược nếu nơi khác tham chiếu). */
    public const DEFAULT_OFFICIAL_AGENCIES = [
        'CTV_NguyenCongNgoc',
        'CTV_VoVanNhu',
        'CTV-TranNhatThanh',
    ];

    /** Danh sách tài khoản test/cũ mặc định bị loại trừ khỏi báo cáo doanh thu. */
    public const DEFAULT_EXCLUDED_AGENCIES = [
        'DL001',
        'legends01',
        'daly002',
        'daly003',
        'kentest',
    ];

    /** Bên agency-v2 giới hạn tối đa 92 ngày mỗi lần gọi. */
    public const MAX_DAYS = 92;

    private string $baseUrl;
    private string $token;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) (Setting::get('agency_report_base_url') ?: config('services.agency_report.base_url', '')), '/');
        $this->token = (string) (Setting::get('agency_report_token') ?: config('services.agency_report.token', ''));
    }

    public function configured(): bool
    {
        return $this->baseUrl !== '' && $this->token !== '';
    }

    /**
     * @return array{ok: bool, data: array<string, mixed>|null, message: string}
     */
    public function daily(string $from, string $to, ?string $agency = null, ?string $game = null): array
    {
        if (! $this->configured()) {
            return ['ok' => false, 'data' => null, 'message' => 'Chưa cấu hình API báo cáo đại lý (Cấu hình hệ thống → Game API).'];
        }

        $query = array_filter(['from' => $from, 'to' => $to, 'agency' => $agency, 'game' => $game], fn ($v) => $v !== null && $v !== '');

        try {
            $response = Http::withToken($this->token)
                ->acceptJson()
                ->timeout(30)
                ->get($this->baseUrl . '/api/reports/v1/daily', $query);
        } catch (ConnectionException $e) {
            Log::warning('AgencyReportService: không kết nối được', ['error' => $e->getMessage()]);

            return ['ok' => false, 'data' => null, 'message' => 'Không kết nối được tới cổng đại lý: ' . $e->getMessage()];
        }

        $data = $response->json('data');

        if ($response->successful() && is_array($data)) {
            if ($agency === null || $agency === '') {
                $this->rememberAgencies($data['closing_balances'] ?? []);
            }
            $this->rememberGames($data['totals']['knb']['by_game'] ?? []);

            return ['ok' => true, 'data' => $data, 'message' => ''];
        }

        $message = $this->errorMessage($response->status(), (array) $response->json('error'));
        Log::warning('AgencyReportService: lỗi API', ['status' => $response->status(), 'error' => $response->json('error')]);

        return ['ok' => false, 'data' => null, 'message' => $message];
    }

    /**
     * KPoint đại lý đã dùng nạp KNB vào từng tài khoản game (mọi đại lý, mọi
     * thời điểm, không phân biệt hoa thường): POST /api/reports/v1/accounts.
     * Cache 60 giây theo đúng danh sách; timeout ngắn để không làm treo trang.
     *
     * @param  array<int, string>  $usernames
     * @return array{ok: bool, data: array<string, array{count: int, kpoint_amount: int, knb_amount: int}>, message: string}
     */
    public function accounts(array $usernames): array
    {
        $usernames = collect($usernames)->map(fn ($u) => mb_strtolower(trim((string) $u)))->filter()->unique()->sort()->values();

        if ($usernames->isEmpty()) {
            return ['ok' => true, 'data' => [], 'message' => ''];
        }
        if (! $this->configured()) {
            return ['ok' => false, 'data' => [], 'message' => 'Chưa cấu hình API báo cáo đại lý.'];
        }

        $game = strtoupper((string) (Setting::get('agency_report_game_code') ?: 'TTTH'));
        $cacheKey = 'agency_report.accounts.' . md5($game . '|' . $usernames->implode(','));

        if (is_array($cached = Cache::get($cacheKey))) {
            return ['ok' => true, 'data' => $cached, 'message' => ''];
        }
        // Vừa lỗi thì 60 giây sau mới thử lại — không bắt mỗi lần mở trang chờ timeout.
        if ($down = Cache::get(self::ACCOUNTS_DOWN_CACHE_KEY)) {
            return ['ok' => false, 'data' => [], 'message' => $down];
        }

        $result = $this->fetchAccounts($game, $usernames->all());
        if ($result['ok']) {
            Cache::put($cacheKey, $result['data'], 60);
        } else {
            Cache::put(self::ACCOUNTS_DOWN_CACHE_KEY, $result['message'], 60);
        }

        return $result;
    }

    /**
     * @param  array<int, string>  $usernames
     * @return array{ok: bool, data: array<string, array{count: int, kpoint_amount: int, knb_amount: int}>, message: string}
     */
    private function fetchAccounts(string $game, array $usernames): array
    {
        try {
            $response = Http::withToken($this->token)
                ->acceptJson()
                ->connectTimeout(3)
                ->timeout(6)
                ->post($this->baseUrl . '/api/reports/v1/accounts', ['game' => $game, 'accounts' => $usernames]);
        } catch (ConnectionException $e) {
            Log::warning('AgencyReportService::accounts: không kết nối được', ['error' => $e->getMessage()]);

            return ['ok' => false, 'data' => [], 'message' => 'Không kết nối được tới cổng đại lý.'];
        }

        $rows = $response->json('data.accounts');

        if (! $response->successful() || ! is_array($rows)) {
            Log::warning('AgencyReportService::accounts: lỗi API', ['status' => $response->status(), 'error' => $response->json('error')]);

            return ['ok' => false, 'data' => [], 'message' => $this->errorMessage($response->status(), (array) $response->json('error'))];
        }

        $data = collect($rows)->mapWithKeys(fn ($r) => [(string) $r['account'] => [
            'count' => (int) $r['count'],
            'kpoint_amount' => (int) $r['kpoint_amount'],
            'knb_amount' => (int) $r['knb_amount'],
        ]])->all();

        return ['ok' => true, 'data' => $data, 'message' => ''];
    }

    /**
     * Danh sách mã đại lý chính thức được tính vào doanh thu.
     * Thứ tự ưu tiên: Cấu hình DB (Settings) -> File config (services.php) -> Hằng số mặc định.
     *
     * @return array<int, string>
     */
    public function officialAgencies(): array
    {
        $db = Setting::get('agency_report_official_agencies');
        if (! empty($db)) {
            $parsed = array_values(array_filter(array_map('trim', explode(',', (string) $db))));
            if ($parsed !== []) {
                return $parsed;
            }
        }

        $config = config('services.agency_report.official_agencies');
        if (is_array($config) && $config !== []) {
            return array_values(array_filter($config));
        }

        return self::DEFAULT_OFFICIAL_AGENCIES;
    }

    /**
     * Danh sách mã đại lý/tài khoản test bị loại trừ khỏi doanh thu.
     * Mọi đại lý khác (kể cả CTV mới thêm sau này) sẽ tự động được tính doanh thu.
     *
     * @return array<int, string>
     */
    public function excludedAgencies(): array
    {
        $db = Setting::get('agency_report_excluded_agencies');
        if (! empty($db)) {
            $parsed = array_values(array_filter(array_map('trim', explode(',', (string) $db))));
            if ($parsed !== []) {
                return $parsed;
            }
        }

        $config = config('services.agency_report.excluded_agencies');
        if (is_array($config) && $config !== []) {
            return array_values(array_filter($config));
        }

        return self::DEFAULT_EXCLUDED_AGENCIES;
    }

    /** Kiểm tra mã đại lý có được tính vào doanh thu chính thức hay không (không nằm trong danh sách loại trừ). */
    public function isOfficialAgency(?string $code): bool
    {
        $normalized = mb_strtolower(trim((string) $code));
        if ($normalized === '') {
            return false;
        }

        foreach ($this->excludedAgencies() as $excluded) {
            if (mb_strtolower(trim($excluded)) === $normalized) {
                return false;
            }
        }

        return true;
    }

    /** @return array<int, array{code: string, name: string}> */
    public function knownAgencies(): array
    {
        return Cache::get(self::AGENCIES_CACHE_KEY, []);
    }

    /** @return array<int, string> */
    public function knownGames(): array
    {
        return Cache::get(self::GAMES_CACHE_KEY, []);
    }

    /** @param array<int, array<string, mixed>> $balances */
    private function rememberAgencies(array $balances): void
    {
        $agencies = collect($balances)
            ->map(fn ($b) => ['code' => (string) ($b['code'] ?? ''), 'name' => (string) ($b['name'] ?? '')])
            ->filter(fn ($a) => $a['code'] !== '')
            ->values()
            ->all();

        if ($agencies !== []) {
            Cache::put(self::AGENCIES_CACHE_KEY, $agencies, now()->addDays(7));
        }
    }

    /** @param array<int, array<string, mixed>> $byGame */
    private function rememberGames(array $byGame): void
    {
        $games = collect($byGame)->pluck('game_code')->filter()
            ->merge($this->knownGames())
            ->unique()->sort()->values()->all();

        Cache::put(self::GAMES_CACHE_KEY, $games, now()->addDays(30));
    }

    /** @param array<string, mixed> $error */
    private function errorMessage(int $status, array $error): string
    {
        $details = collect($error['details'] ?? [])->flatten()->filter()->implode(' ');

        return match (true) {
            $status === 401 => 'Token API báo cáo không đúng (401).',
            $status === 403 => 'Cổng đại lý từ chối IP của server admin (403). ' . ($error['message'] ?? ''),
            $status === 404 => 'API báo cáo chưa bật bên cổng đại lý, hoặc sai Base URL (404).',
            $status === 422 => 'Tham số không hợp lệ: ' . ($details ?: ($error['message'] ?? '')),
            $status === 429 => 'Gọi quá nhiều lần, thử lại sau ít phút (429).',
            default => "Cổng đại lý trả lỗi HTTP {$status}" . (isset($error['message']) ? ': ' . $error['message'] : '.'),
        };
    }
}
