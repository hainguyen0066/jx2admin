<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Setting;
use App\Services\AgencyReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AgencyExclusionReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_include_phoenix_and_future_ctvs_while_excluding_test_accounts(): void
    {
        $admin = Admin::query()->create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'secret-password',
            'role' => 'admin',
        ]);

        Setting::set('agency_report_base_url', 'https://agency.example.test');
        Setting::set('agency_report_token', 'test-token');
        Setting::set('agency_report_excluded_agencies', 'DL001, legends01, daly002, daly003, kentest');

        $kpointEmpty = [
            'manual_credit' => ['count' => 0, 'amount' => 0],
            'vnpay_funding' => ['count' => 0, 'amount' => 0],
            'reversal' => ['count' => 0, 'amount' => 0],
            'correction' => ['count' => 0, 'amount' => 0],
            'credited_net' => 0,
            'exchange_consumed' => ['count' => 0, 'amount' => 0],
        ];

        Http::fake([
            'https://agency.example.test/api/reports/v1/daily*' => Http::response([
                'data' => [
                    'final' => true,
                    'closing_balances' => [
                        ['code' => 'DL001', 'name' => 'dai ly 1', 'available' => 0, 'reserved' => 0],
                        ['code' => 'legends01', 'name' => 'Nguyễn Trung Hiếu', 'available' => 0, 'reserved' => 0],
                        ['code' => 'kentest', 'name' => 'kentest', 'available' => 0, 'reserved' => 0],
                        ['code' => 'CTV_VoVanNhu', 'name' => 'Võ Văn Như', 'available' => 100, 'reserved' => 0],
                        ['code' => 'CTV_PHOENIXNGOC', 'name' => 'Phoenix Ngọc', 'available' => 200, 'reserved' => 0],
                        ['code' => 'CTV_NEW2027', 'name' => 'CTV Mới', 'available' => 50, 'reserved' => 0],
                    ],
                    'rows' => [
                        [
                            'date' => now()->format('Y-m-d'),
                            'final' => true,
                            'agency' => ['code' => 'legends01', 'name' => 'Nguyễn Trung Hiếu'],
                            'kpoint' => $kpointEmpty,
                            'knb' => ['count' => 1, 'knb_amount' => 999, 'kpoint_amount' => 999],
                            'balance' => ['available_open' => 0, 'available_close' => 0, 'reserved_close' => 0],
                        ],
                        [
                            'date' => now()->format('Y-m-d'),
                            'final' => true,
                            'agency' => ['code' => 'CTV_VoVanNhu', 'name' => 'Võ Văn Như'],
                            'kpoint' => $kpointEmpty,
                            'knb' => ['count' => 2, 'knb_amount' => 100, 'kpoint_amount' => 100],
                            'balance' => ['available_open' => 0, 'available_close' => 100, 'reserved_close' => 0],
                        ],
                        [
                            'date' => now()->format('Y-m-d'),
                            'final' => true,
                            'agency' => ['code' => 'CTV_PHOENIXNGOC', 'name' => 'Phoenix Ngọc'],
                            'kpoint' => $kpointEmpty,
                            'knb' => ['count' => 3, 'knb_amount' => 250, 'kpoint_amount' => 250],
                            'balance' => ['available_open' => 0, 'available_close' => 200, 'reserved_close' => 0],
                        ],
                        [
                            'date' => now()->format('Y-m-d'),
                            'final' => true,
                            'agency' => ['code' => 'CTV_NEW2027', 'name' => 'CTV Mới'],
                            'kpoint' => $kpointEmpty,
                            'knb' => ['count' => 1, 'knb_amount' => 50, 'kpoint_amount' => 50],
                            'balance' => ['available_open' => 0, 'available_close' => 50, 'reserved_close' => 0],
                        ],
                    ],
                ],
            ], 200),
        ]);

        // 1. Báo cáo doanh thu tổng hợp: chỉ cộng 100 + 250 + 50 = 400 KNB (400.000 đ), loại legends01 (999 KNB)
        $reportResponse = $this->actingAs($admin, 'admin')->get(route('admin.reports.index'));
        $reportResponse->assertOk()
            ->assertSee('400,000 đ')
            ->assertSee('CTV_PHOENIXNGOC')
            ->assertSee('CTV_NEW2027')
            ->assertDontSee('legends01');

        // 2. Báo cáo đại lý chi tiết: hiển thị Phoenix Ngọc & CTV mới, loại legends01/DL001/kentest
        $agencyResponse = $this->actingAs($admin, 'admin')->get(route('admin.agency-reports.index'));
        $agencyResponse->assertOk()
            ->assertSee('400,000 đ')
            ->assertSee('Phoenix Ngọc')
            ->assertSee('CTV_NEW2027');

        $service = app(AgencyReportService::class);
        $this->assertFalse($service->isOfficialAgency('LEGENDS01'));
        $this->assertFalse($service->isOfficialAgency('kentest'));
        $this->assertTrue($service->isOfficialAgency('CTV_PHOENIXNGOC'));
        $this->assertTrue($service->isOfficialAgency('CTV_ANY_FUTURE'));
    }
}
