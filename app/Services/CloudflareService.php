<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Dịch vụ giao tiếp với Cloudflare API v4 để quản lý Cache (Purge Cache).
 */
class CloudflareService
{
    private string $zoneId;
    private string $apiToken;

    public function __construct()
    {
        $this->zoneId   = trim((string) (config('services.cloudflare.zone_id') ?: env('CLOUDFLARE_ZONE_ID', '')));
        $this->apiToken = trim((string) (config('services.cloudflare.api_token') ?: env('CLOUDFLARE_API_TOKEN', '')));
    }

    public function isConfigured(): bool
    {
        return $this->zoneId !== '' && $this->apiToken !== '';
    }

    public function getZoneId(): string
    {
        return $this->zoneId;
    }

    /**
     * Xoá toàn bộ Cache (Purge Everything) trên Cloudflare và xoá luôn Application Cache Laravel.
     * Tương đương nút "Purge Everything" trên Dashboard Cloudflare.
     *
     * @return array{ok: bool, message: string}
     */
    public function purgeEverything(): array
    {
        if (! $this->isConfigured()) {
            return [
                'ok'      => false,
                'message' => 'Chưa cấu hình Cloudflare Zone ID hoặc API Token trong hệ thống.',
            ];
        }

        // 1. Xoá Application Cache trên Laravel (đặc biệt là settings.all để link mới nhận ngay)
        try {
            \Illuminate\Support\Facades\Cache::flush();
            \Illuminate\Support\Facades\Artisan::call('cache:clear');
            \Illuminate\Support\Facades\Artisan::call('view:clear');
        } catch (\Throwable $e) {
            Log::warning('CloudflareService: Không xoá được local cache: ' . $e->getMessage());
        }

        // 2. Xoá toàn bộ Cache CDN Cloudflare
        try {
            $response = Http::withToken($this->apiToken)
                ->timeout(20)
                ->post("https://api.cloudflare.com/client/v4/zones/{$this->zoneId}/purge_cache", [
                    'purge_everything' => true,
                ]);

            $data = $response->json() ?? [];

            if ($response->successful() && ($data['success'] ?? false)) {
                Setting::set('cloudflare_last_purged_at', now()->format('Y-m-d H:i:s'));
                Log::info('CloudflareService: Purge Everything thành công', ['zone_id' => $this->zoneId]);

                return [
                    'ok'      => true,
                    'message' => 'Đã xoá sạch toàn bộ Cache Cloudflare & Cache Server thành công! Link và nội dung website đã được cập nhật mới nhất.',
                ];
            }

            $errorMsg = $data['errors'][0]['message'] ?? ('HTTP ' . $response->status());
            Log::warning('CloudflareService: Purge cache thất bại', ['error' => $errorMsg, 'response' => $data]);

            return [
                'ok'      => false,
                'message' => 'Cloudflare từ chối: ' . $errorMsg,
            ];
        } catch (\Throwable $e) {
            Log::error('CloudflareService: Lỗi kết nối Cloudflare: ' . $e->getMessage());

            return [
                'ok'      => false,
                'message' => 'Lỗi kết nối tới máy chủ Cloudflare: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Xoá Cache theo danh sách URL cụ thể.
     *
     * @param  list<string>  $urls
     * @return array{ok: bool, message: string}
     */
    public function purgeUrls(array $urls): array
    {
        if (! $this->isConfigured()) {
            return [
                'ok'      => false,
                'message' => 'Chưa cấu hình Cloudflare Zone ID hoặc API Token.',
            ];
        }

        $urls = array_values(array_filter(array_map('trim', $urls), fn ($u) => $u !== ''));
        if (empty($urls)) {
            return [
                'ok'      => false,
                'message' => 'Vui lòng nhập ít nhất một URL cần xoá cache.',
            ];
        }

        // Tự động thêm cả phiên bản có và không có dấu gạch chéo cuối (trailing slash) cho trang chủ
        $expandedUrls = [];
        foreach ($urls as $url) {
            $expandedUrls[] = $url;
            $parsed = parse_url($url);
            if (isset($parsed['scheme'], $parsed['host'])) {
                $path = $parsed['path'] ?? '/';
                if ($path === '/' || $path === '') {
                    $expandedUrls[] = rtrim($url, '/') . '/';
                    $expandedUrls[] = rtrim($url, '/');
                }
            }
        }
        $urls = array_values(array_unique($expandedUrls));

        // 1. Xoá Application Cache trên Laravel để origin server sẵn sàng phục vụ dữ liệu mới nhất
        try {
            \Illuminate\Support\Facades\Cache::flush();
            \Illuminate\Support\Facades\Artisan::call('cache:clear');
            \Illuminate\Support\Facades\Artisan::call('view:clear');
        } catch (\Throwable $e) {
            Log::warning('CloudflareService: Không xoá được local cache: ' . $e->getMessage());
        }

        // 2. Gửi request Purge URL lên Cloudflare
        try {
            $response = Http::withToken($this->apiToken)
                ->timeout(20)
                ->post("https://api.cloudflare.com/client/v4/zones/{$this->zoneId}/purge_cache", [
                    'files' => $urls,
                ]);

            $data = $response->json() ?? [];

            if ($response->successful() && ($data['success'] ?? false)) {
                Setting::set('cloudflare_last_purged_at', now()->format('Y-m-d H:i:s'));

                return [
                    'ok'      => true,
                    'message' => 'Đã xoá cache Cloudflare & Cache Server thành công cho ' . count($urls) . ' đường dẫn (URL).',
                ];
            }

            $errorMsg = $data['errors'][0]['message'] ?? ('HTTP ' . $response->status());

            return [
                'ok'      => false,
                'message' => 'Cloudflare từ chối: ' . $errorMsg,
            ];
        } catch (\Throwable $e) {
            return [
                'ok'      => false,
                'message' => 'Lỗi kết nối tới máy chủ Cloudflare: ' . $e->getMessage(),
            ];
        }
    }
}
