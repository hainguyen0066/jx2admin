<x-admin-layout>
    <x-slot name="header">Báo cáo đại lý</x-slot>

    @php
        $totals = $data['totals'] ?? null;
        $n = fn ($v) => number_format((int) $v);
    @endphp

    {{-- Bộ lọc --}}
    <form method="GET" action="{{ route('admin.agency-reports.index') }}" class="mb-4 flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2">
        <x-date-range-picker :from="$from" :to="$to" :max="$today" :max-days="\App\Services\AgencyReportService::MAX_DAYS" />

        <select name="agency" class="rounded-lg border-gray-300 shadow-sm text-sm w-full sm:w-auto">
            <option value="">Tất cả đại lý</option>
            @foreach ($agencies as $a)
                <option value="{{ $a['code'] }}" @selected($agency === $a['code'])>{{ $a['code'] }} — {{ $a['name'] }}</option>
            @endforeach
            @if ($agency && ! collect($agencies)->contains('code', $agency))
                <option value="{{ $agency }}" selected>{{ $agency }}</option>
            @endif
        </select>

        <select name="game" class="rounded-lg border-gray-300 shadow-sm text-sm w-full sm:w-auto" title="Chỉ lọc phần KNB; KPoint thuộc ví đại lý, không gắn với game">
            <option value="">Tất cả game</option>
            @foreach ($games as $g)
                <option value="{{ $g }}" @selected($game === $g)>{{ $g }}</option>
            @endforeach
            @if ($game && ! in_array($game, $games, true))
                <option value="{{ $game }}" selected>{{ $game }}</option>
            @endif
        </select>

        <button type="submit" class="btn btn-primary w-full sm:w-auto">Xem</button>
    </form>

    @if ($errors->any())
        <div class="mb-4 rounded-md bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm">{{ $errors->first() }}</div>
    @endif

    @if ($error)
        <div class="mb-4 rounded-md bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm">
            {{ $error }}
            <a href="{{ route('admin.settings.edit') }}" class="underline ml-1">Cấu hình</a>
        </div>
    @endif

    @if ($data)
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs text-gray-500">
                Giờ Việt Nam, {{ $from->format('d/m/Y') }} – {{ $to->format('d/m/Y') }}.
                @unless ($data['final'] ?? false)
                    <span class="text-amber-600">Khoảng này gồm hôm nay nên số liệu còn thay đổi.</span>
                @endunless
                @if ($game)
                    Lọc game <strong>{{ $game }}</strong> chỉ áp dụng cho phần KNB.
                @endif
            </p>
            @if (!$agency)
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-800 border border-emerald-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span>
                    Đang lọc {{ count($officialAgencies) }} đại lý chính thức (đã loại trừ tài khoản test)
                </span>
            @endif
        </div>

        {{-- Tổng hợp: Thẻ Doanh thu nổi bật + các chỉ số --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4 mb-6">
            {{-- Card 1: Tổng doanh thu VND --}}
            <div class="bg-white shadow-sm rounded-lg p-5 border-t-4 border-green-500">
                <p class="text-sm text-gray-500 font-medium">Tổng doanh thu (VND)</p>
                <p class="text-2xl font-bold text-green-600 mt-1">{{ number_format($totalVnd) }} đ</p>
                <p class="text-xs text-gray-400 mt-1">
                    {{ $n($totals['knb']['knb_amount']) }} KNB quy đổi ×1.000 đ
                </p>
            </div>

            {{-- Card 2: KNB đã nạp vào game --}}
            <div class="bg-white shadow-sm rounded-lg p-5 border-t-4 border-amber-500">
                <p class="text-sm text-gray-500 font-medium">KNB nạp vào game</p>
                <p class="text-2xl font-bold text-amber-600 mt-1">{{ $n($totals['knb']['knb_amount']) }}</p>
                <p class="text-xs text-gray-400 mt-1">
                    {{ $n($totals['knb']['count']) }} GD · dùng {{ $n($totals['knb']['kpoint_amount']) }} KPoint
                </p>
            </div>

            {{-- Card 3: KPoint nạp ròng --}}
            <div class="bg-white shadow-sm rounded-lg p-5 border-t-4 border-blue-500">
                <p class="text-sm text-gray-500 font-medium">KPoint nạp ròng</p>
                <p class="text-2xl font-bold text-blue-600 mt-1">{{ $n($totals['kpoint']['credited_net']) }}</p>
                <p class="text-xs text-gray-400 mt-1">
                    VNPAY {{ $n($totals['kpoint']['vnpay_funding']['amount']) }}
                    + Admin cộng {{ $n($totals['kpoint']['manual_credit']['amount']) }}
                    − thu hồi {{ $n($totals['kpoint']['reversal']['amount']) }}
                </p>
            </div>

            {{-- Card 4: Đại lý nạp qua VNPAY --}}
            <div class="bg-white shadow-sm rounded-lg p-5 border-t-4 border-indigo-500">
                <p class="text-sm text-gray-500 font-medium">Đại lý nạp qua VNPAY</p>
                <p class="text-2xl font-bold text-indigo-600 mt-1">{{ $n($totals['kpoint']['vnpay_funding']['amount']) }}</p>
                <p class="text-xs text-gray-400 mt-1">{{ $n($totals['kpoint']['vnpay_funding']['count']) }} giao dịch</p>
            </div>

            {{-- Card 5: Số dư ví đại lý cuối kỳ --}}
            <div class="bg-white shadow-sm rounded-lg p-5 border-t-4 border-gray-400">
                <p class="text-sm text-gray-500 font-medium">Số dư ví cuối kỳ</p>
                <p class="text-2xl font-bold text-gray-800 mt-1">{{ $n($totals['balance']['available_close']) }}</p>
                <p class="text-xs text-gray-400 mt-1">
                    @if ($totals['balance']['reserved_close'])
                        Đang giữ: {{ $n($totals['balance']['reserved_close']) }}
                    @else
                        Khả dụng
                    @endif
                </p>
            </div>
        </div>

        {{-- Biểu đồ theo ngày --}}
        <div class="bg-white shadow-sm rounded-lg p-4 sm:p-6 mb-6">
            <h2 class="font-semibold text-gray-800 mb-4">KPoint theo ngày</h2>
            <div class="relative h-60 sm:h-72">
                <canvas id="agency-chart"></canvas>
            </div>
        </div>

        {{-- Theo đại lý --}}
        <div class="bg-white shadow-sm rounded-lg overflow-hidden mb-6">
            <div class="px-5 py-4 border-b flex justify-between items-center">
                <h2 class="font-semibold text-gray-800">Theo đại lý</h2>
                @if (!$agency)
                    <span class="text-xs text-gray-500">Hiển thị {{ count($byAgency) }} đại lý chính thức</span>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-500 text-left">
                        <tr>
                            <th class="px-5 py-3">Đại lý</th>
                            <th class="px-5 py-3 text-right">Nạp VNPAY</th>
                            <th class="px-5 py-3 text-right">Admin cộng</th>
                            <th class="px-5 py-3 text-right">Thu hồi</th>
                            <th class="px-5 py-3 text-right">Nạp ròng</th>
                            <th class="px-5 py-3 text-right">Điều chỉnh</th>
                            <th class="px-5 py-3 text-right">Dùng đổi KNB</th>
                            <th class="px-5 py-3 text-right">KNB đã nạp</th>
                            <th class="px-5 py-3 text-right">Doanh thu (VND)</th>
                            <th class="px-5 py-3 text-right">Số dư cuối kỳ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($byAgency as $a)
                            <tr>
                                <td class="px-5 py-3">
                                    <a href="{{ route('admin.agency-reports.index', ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d'), 'agency' => $a['code'], 'game' => $game]) }}"
                                       class="font-medium text-indigo-600 hover:underline">{{ $a['code'] }}</a>
                                    <span class="block text-xs text-gray-400">{{ $a['name'] }}</span>
                                </td>
                                <td class="px-5 py-3 text-right">{{ $n($a['vnpay']) }}</td>
                                <td class="px-5 py-3 text-right">{{ $n($a['manual']) }}</td>
                                <td class="px-5 py-3 text-right {{ $a['reversal'] ? 'text-red-600' : '' }}">{{ $n($a['reversal']) }}</td>
                                <td class="px-5 py-3 text-right font-semibold text-blue-600">{{ $n($a['credited_net']) }}</td>
                                <td class="px-5 py-3 text-right {{ $a['correction'] ? '' : 'text-gray-300' }}">{{ $a['correction'] > 0 ? '+' : '' }}{{ $n($a['correction']) }}</td>
                                <td class="px-5 py-3 text-right">{{ $n($a['consumed']) }}</td>
                                <td class="px-5 py-3 text-right font-semibold text-amber-600">
                                    {{ $n($a['knb']) }}
                                    <span class="block text-xs text-gray-400 font-normal">{{ $n($a['knb_count']) }} GD</span>
                                </td>
                                <td class="px-5 py-3 text-right font-bold text-green-600">
                                    {{ number_format($a['knb'] * 1000) }} đ
                                </td>
                                <td class="px-5 py-3 text-right">
                                    {{ $n($a['available']) }}
                                    @if ($a['reserved'])
                                        <span class="block text-xs text-gray-400">giữ {{ $n($a['reserved']) }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="px-5 py-6 text-center text-gray-400">Không có đại lý nào.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-gray-50 border-t-2 font-semibold">
                        <tr>
                            <td class="px-5 py-3 text-gray-900">Tổng cộng ({{ count($byAgency) }} đại lý)</td>
                            <td class="px-5 py-3 text-right">{{ $n($totals['kpoint']['vnpay_funding']['amount'] ?? 0) }}</td>
                            <td class="px-5 py-3 text-right">{{ $n($totals['kpoint']['manual_credit']['amount'] ?? 0) }}</td>
                            <td class="px-5 py-3 text-right {{ !empty($totals['kpoint']['reversal']['amount']) ? 'text-red-600' : '' }}">{{ $n($totals['kpoint']['reversal']['amount'] ?? 0) }}</td>
                            <td class="px-5 py-3 text-right text-blue-600">{{ $n($totals['kpoint']['credited_net'] ?? 0) }}</td>
                            <td class="px-5 py-3 text-right">{{ ($totals['kpoint']['correction']['amount'] ?? 0) > 0 ? '+' : '' }}{{ $n($totals['kpoint']['correction']['amount'] ?? 0) }}</td>
                            <td class="px-5 py-3 text-right">{{ $n($totals['kpoint']['exchange_consumed']['amount'] ?? 0) }}</td>
                            <td class="px-5 py-3 text-right text-amber-600">{{ $n($totals['knb']['knb_amount'] ?? 0) }}</td>
                            <td class="px-5 py-3 text-right font-bold text-green-600 text-base">{{ number_format($totalVnd) }} đ</td>
                            <td class="px-5 py-3 text-right">{{ $n($totals['balance']['available_close'] ?? 0) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- Theo game --}}
        <div class="bg-white shadow-sm rounded-lg overflow-hidden mb-6">
            <div class="px-5 py-4 border-b">
                <h2 class="font-semibold text-gray-800">KNB theo game</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-500 text-left">
                        <tr>
                            <th class="px-5 py-3">Game</th>
                            <th class="px-5 py-3 text-right">Số giao dịch</th>
                            <th class="px-5 py-3 text-right">KNB đã nạp</th>
                            <th class="px-5 py-3 text-right">KPoint đã dùng</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($totals['knb']['by_game'] as $g)
                            <tr>
                                <td class="px-5 py-3 font-medium">{{ $g['game_code'] }}</td>
                                <td class="px-5 py-3 text-right">{{ $n($g['count']) }}</td>
                                <td class="px-5 py-3 text-right">{{ $n($g['knb_amount']) }}</td>
                                <td class="px-5 py-3 text-right">{{ $n($g['kpoint_amount']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-6 text-center text-gray-400">Không có giao dịch KNB trong khoảng này.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Chi tiết từng ngày --}}
        <details class="bg-white shadow-sm rounded-lg overflow-hidden">
            <summary class="px-5 py-4 cursor-pointer font-semibold text-gray-800">
                Chi tiết theo ngày <span class="text-xs font-normal text-gray-400">({{ count($data['rows']) }} dòng, chỉ ngày có phát sinh)</span>
            </summary>
            <div class="overflow-x-auto border-t">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-500 text-left">
                        <tr>
                            <th class="px-5 py-3">Ngày</th>
                            <th class="px-5 py-3">Đại lý</th>
                            <th class="px-5 py-3 text-right">Nạp VNPAY</th>
                            <th class="px-5 py-3 text-right">Admin cộng</th>
                            <th class="px-5 py-3 text-right">Thu hồi</th>
                            <th class="px-5 py-3 text-right">Nạp ròng</th>
                            <th class="px-5 py-3 text-right">Dùng đổi KNB</th>
                            <th class="px-5 py-3 text-right">KNB</th>
                            <th class="px-5 py-3 text-right">Doanh thu (VND)</th>
                            <th class="px-5 py-3 text-right">Số dư đầu → cuối</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse (array_reverse($data['rows']) as $row)
                            <tr>
                                <td class="px-5 py-2 whitespace-nowrap">
                                    {{ \Carbon\Carbon::parse($row['date'])->format('d/m/Y') }}
                                    @unless ($row['final'])
                                        <span class="text-xs text-amber-600">(tạm)</span>
                                    @endunless
                                </td>
                                <td class="px-5 py-2">{{ $row['agency']['code'] }}</td>
                                <td class="px-5 py-2 text-right">{{ $n($row['kpoint']['vnpay_funding']['amount']) }}</td>
                                <td class="px-5 py-2 text-right">{{ $n($row['kpoint']['manual_credit']['amount']) }}</td>
                                <td class="px-5 py-2 text-right">{{ $n($row['kpoint']['reversal']['amount']) }}</td>
                                <td class="px-5 py-2 text-right font-semibold">{{ $n($row['kpoint']['credited_net']) }}</td>
                                <td class="px-5 py-2 text-right">{{ $n($row['kpoint']['exchange_consumed']['amount']) }}</td>
                                <td class="px-5 py-2 text-right font-medium text-amber-600">{{ $n($row['knb']['knb_amount']) }}</td>
                                <td class="px-5 py-2 text-right font-semibold text-green-600">{{ number_format($row['knb']['knb_amount'] * 1000) }} đ</td>
                                <td class="px-5 py-2 text-right whitespace-nowrap text-gray-500">{{ $n($row['balance']['available_open']) }} → {{ $n($row['balance']['available_close']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="px-5 py-6 text-center text-gray-400">Không có phát sinh trong khoảng này.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </details>

        <script src="{{ asset('vendor/chartjs/chart.umd.js') }}"></script>
        <script>
            const isMobile = window.innerWidth < 640;
            new Chart(document.getElementById('agency-chart'), {
                type: 'bar',
                data: {
                    labels: @json(array_map(fn ($d) => \Carbon\Carbon::parse($d)->format('d/m'), array_keys($byDay))),
                    datasets: [
                        { label: 'Nạp VNPAY', data: @json(array_column($byDay, 'vnpay')), backgroundColor: '#4f46e5', stack: 'in', maxBarThickness: isMobile ? 16 : 24 },
                        { label: 'Admin cộng', data: @json(array_column($byDay, 'manual')), backgroundColor: '#a5b4fc', stack: 'in', maxBarThickness: isMobile ? 16 : 24 },
                        { label: 'Dùng đổi KNB', data: @json(array_column($byDay, 'consumed')), backgroundColor: '#f59e0b', stack: 'out', maxBarThickness: isMobile ? 16 : 24 }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top',
                            labels: {
                                boxWidth: 12,
                                font: { size: isMobile ? 11 : 12 }
                            }
                        },
                        tooltip: { callbacks: { label: c => c.dataset.label + ': ' + c.parsed.y.toLocaleString('vi-VN') } }
                    },
                    scales: {
                        x: {
                            stacked: true,
                            ticks: {
                                maxRotation: 0,
                                autoSkip: true,
                                maxTicksLimit: isMobile ? 6 : 14,
                                font: { size: isMobile ? 10 : 12 }
                            }
                        },
                        y: {
                            stacked: true,
                            beginAtZero: true,
                            ticks: {
                                font: { size: isMobile ? 10 : 12 },
                                callback: function(val) {
                                    if (val >= 1000000) return (val / 1000000).toLocaleString('vi-VN') + ' tr';
                                    if (val >= 1000) return (val / 1000).toLocaleString('vi-VN') + ' k';
                                    return val.toLocaleString('vi-VN');
                                }
                            }
                        }
                    }
                }
            });
        </script>
    @endif
</x-admin-layout>
