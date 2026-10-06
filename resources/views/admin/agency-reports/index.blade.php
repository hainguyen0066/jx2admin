<x-admin-layout>
    <x-slot name="header">Báo cáo đại lý</x-slot>

    @php
        $totals = $data['totals'] ?? null;
        $n = fn ($v) => number_format((int) $v);
    @endphp

    {{-- Bộ lọc --}}
    <form method="GET" action="{{ route('admin.agency-reports.index') }}" class="mb-4 flex flex-wrap items-center gap-2">
        <x-date-range-picker :from="$from" :to="$to" :max="$today" :max-days="\App\Services\AgencyReportService::MAX_DAYS" />

        <select name="agency" class="rounded-lg border-gray-300 shadow-sm text-sm">
            <option value="">Tất cả đại lý</option>
            @foreach ($agencies as $a)
                <option value="{{ $a['code'] }}" @selected($agency === $a['code'])>{{ $a['code'] }} — {{ $a['name'] }}</option>
            @endforeach
            @if ($agency && ! collect($agencies)->contains('code', $agency))
                <option value="{{ $agency }}" selected>{{ $agency }}</option>
            @endif
        </select>

        <select name="game" class="rounded-lg border-gray-300 shadow-sm text-sm" title="Chỉ lọc phần KNB; KPoint thuộc ví đại lý, không gắn với game">
            <option value="">Tất cả game</option>
            @foreach ($games as $g)
                <option value="{{ $g }}" @selected($game === $g)>{{ $g }}</option>
            @endforeach
            @if ($game && ! in_array($game, $games, true))
                <option value="{{ $game }}" selected>{{ $game }}</option>
            @endif
        </select>

        <button type="submit" class="btn btn-primary">Xem</button>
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
        <p class="mb-4 text-xs text-gray-500">
            Giờ Việt Nam, {{ $from->format('d/m/Y') }} – {{ $to->format('d/m/Y') }}.
            @unless ($data['final'] ?? false)
                <span class="text-amber-600">Khoảng này gồm hôm nay nên số liệu còn thay đổi.</span>
            @endunless
            @if ($game)
                Lọc game <strong>{{ $game }}</strong> chỉ áp dụng cho phần KNB.
            @endif
        </p>

        {{-- Tổng hợp --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
            <div class="bg-white shadow-sm rounded-lg p-5">
                <p class="text-sm text-gray-500">KPoint nạp ròng</p>
                <p class="text-2xl font-bold text-green-600 mt-1">{{ $n($totals['kpoint']['credited_net']) }}</p>
                <p class="text-xs text-gray-400 mt-1">
                    VNPAY {{ $n($totals['kpoint']['vnpay_funding']['amount']) }}
                    + Admin cộng {{ $n($totals['kpoint']['manual_credit']['amount']) }}
                    − thu hồi {{ $n($totals['kpoint']['reversal']['amount']) }}
                </p>
            </div>
            <div class="bg-white shadow-sm rounded-lg p-5">
                <p class="text-sm text-gray-500">Đại lý nạp qua VNPAY</p>
                <p class="text-2xl font-bold text-indigo-600 mt-1">{{ $n($totals['kpoint']['vnpay_funding']['amount']) }}</p>
                <p class="text-xs text-gray-400 mt-1">{{ $n($totals['kpoint']['vnpay_funding']['count']) }} giao dịch</p>
            </div>
            <div class="bg-white shadow-sm rounded-lg p-5">
                <p class="text-sm text-gray-500">KNB đã nạp vào game</p>
                <p class="text-2xl font-bold text-amber-600 mt-1">{{ $n($totals['knb']['knb_amount']) }}</p>
                <p class="text-xs text-gray-400 mt-1">
                    {{ $n($totals['knb']['count']) }} giao dịch · dùng {{ $n($totals['knb']['kpoint_amount']) }} KPoint
                </p>
            </div>
            <div class="bg-white shadow-sm rounded-lg p-5">
                <p class="text-sm text-gray-500">Số dư ví đại lý cuối kỳ</p>
                <p class="text-2xl font-bold text-gray-800 mt-1">{{ $n($totals['balance']['available_close']) }}</p>
                <p class="text-xs text-gray-400 mt-1">
                    Đầu kỳ {{ $n($totals['balance']['available_open']) }}
                    @if ($totals['balance']['reserved_close'])
                        · đang giữ {{ $n($totals['balance']['reserved_close']) }}
                    @endif
                </p>
            </div>
        </div>

        {{-- Biểu đồ theo ngày --}}
        <div class="bg-white shadow-sm rounded-lg p-6 mb-6">
            <h2 class="font-semibold text-gray-800 mb-4">KPoint theo ngày</h2>
            <canvas id="agency-chart" height="90"></canvas>
        </div>

        {{-- Theo đại lý --}}
        <div class="bg-white shadow-sm rounded-lg overflow-hidden mb-6">
            <div class="px-5 py-4 border-b">
                <h2 class="font-semibold text-gray-800">Theo đại lý</h2>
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
                                <td class="px-5 py-3 text-right font-semibold text-green-600">{{ $n($a['credited_net']) }}</td>
                                <td class="px-5 py-3 text-right {{ $a['correction'] ? '' : 'text-gray-300' }}">{{ $a['correction'] > 0 ? '+' : '' }}{{ $n($a['correction']) }}</td>
                                <td class="px-5 py-3 text-right">{{ $n($a['consumed']) }}</td>
                                <td class="px-5 py-3 text-right">
                                    {{ $n($a['knb']) }}
                                    <span class="block text-xs text-gray-400">{{ $n($a['knb_count']) }} GD</span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    {{ $n($a['available']) }}
                                    @if ($a['reserved'])
                                        <span class="block text-xs text-gray-400">giữ {{ $n($a['reserved']) }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="px-5 py-6 text-center text-gray-400">Không có đại lý nào.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Theo game --}}
        <div class="bg-white shadow-sm rounded-lg overflow-hidden mb-6">
            <div class="px-5 py-4 border-b">
                <h2 class="font-semibold text-gray-800">KNB theo game</h2>
            </div>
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
                                <td class="px-5 py-2 text-right">{{ $n($row['knb']['knb_amount']) }}</td>
                                <td class="px-5 py-2 text-right whitespace-nowrap text-gray-500">{{ $n($row['balance']['available_open']) }} → {{ $n($row['balance']['available_close']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="px-5 py-6 text-center text-gray-400">Không có phát sinh trong khoảng này.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </details>

        <script src="{{ asset('vendor/chartjs/chart.umd.js') }}"></script>
        <script>
            new Chart(document.getElementById('agency-chart'), {
                type: 'bar',
                data: {
                    labels: @json(array_map(fn ($d) => \Carbon\Carbon::parse($d)->format('d/m'), array_keys($byDay))),
                    datasets: [
                        { label: 'Nạp VNPAY', data: @json(array_column($byDay, 'vnpay')), backgroundColor: '#4f46e5', stack: 'in' },
                        { label: 'Admin cộng', data: @json(array_column($byDay, 'manual')), backgroundColor: '#a5b4fc', stack: 'in' },
                        { label: 'Dùng đổi KNB', data: @json(array_column($byDay, 'consumed')), backgroundColor: '#f59e0b', stack: 'out' }
                    ]
                },
                options: {
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        tooltip: { callbacks: { label: c => c.dataset.label + ': ' + c.parsed.y.toLocaleString('vi-VN') } }
                    },
                    scales: {
                        x: { stacked: true },
                        y: { stacked: true, beginAtZero: true, ticks: { callback: value => value.toLocaleString('vi-VN') } }
                    }
                }
            });
        </script>
    @endif
</x-admin-layout>
