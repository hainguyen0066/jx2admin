<x-admin-layout>
    <x-slot name="header">Báo cáo doanh thu</x-slot>

    {{-- Bộ chọn khoảng thời gian --}}
    <form method="GET" action="{{ route('admin.reports.index') }}" class="mb-6 flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2">
        <div class="flex items-center gap-2">
            <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="rounded-md border-gray-300 shadow-sm text-sm flex-1 sm:flex-initial">
            <span class="text-gray-400 text-sm">đến</span>
            <input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="rounded-md border-gray-300 shadow-sm text-sm flex-1 sm:flex-initial">
            <button type="submit" class="btn btn-primary">Xem</button>
        </div>

        <div class="flex items-center gap-1.5 flex-wrap">
            <span class="hidden sm:inline-block mx-1 text-gray-300">|</span>
            <a href="{{ route('admin.reports.index', ['from' => today()->format('Y-m-d'), 'to' => today()->format('Y-m-d')]) }}"
               class="btn btn-secondary flex-1 sm:flex-initial text-center text-xs sm:text-sm">Hôm nay</a>
            <a href="{{ route('admin.reports.index', ['from' => now()->subDays(6)->format('Y-m-d'), 'to' => today()->format('Y-m-d')]) }}"
               class="btn btn-secondary flex-1 sm:flex-initial text-center text-xs sm:text-sm">7 ngày</a>
            <a href="{{ route('admin.reports.index', ['from' => now()->startOfMonth()->format('Y-m-d'), 'to' => today()->format('Y-m-d')]) }}"
               class="btn btn-secondary flex-1 sm:flex-initial text-center text-xs sm:text-sm">Tháng này</a>
        </div>
    </form>

    @if ($agencyError)
        <div class="mb-6 rounded-md bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 text-xs flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-amber-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                </svg>
                <span><strong>Lưu ý số liệu đại lý:</strong> {{ $agencyError }}</span>
            </div>
            <a href="{{ route('admin.settings.edit') }}" class="text-indigo-600 hover:underline font-medium ml-2">Cấu hình API</a>
        </div>
    @endif

    {{-- Tổng hợp 3 cột theo yêu cầu --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        {{-- Cột 1: Tổng doanh thu (Admin CP + 3 đại lý x1000) --}}
        <div class="bg-white shadow-sm rounded-lg p-5 border-t-4 border-green-500">
            <p class="text-sm text-gray-500 font-medium">Tổng doanh thu</p>
            <p class="text-2xl font-bold text-green-600 mt-1">{{ number_format($totalRevenue) }} đ</p>
            <p class="text-xs text-gray-400 mt-2">
                Gồm: VNPay {{ number_format($vnpayVnd) }} đ + Đại lý {{ number_format($agencyVnd) }} đ
            </p>
        </div>

        {{-- Cột 2: Doanh thu từ VN Pay --}}
        <div class="bg-white shadow-sm rounded-lg p-5 border-t-4 border-indigo-500">
            <p class="text-sm text-gray-500 font-medium">Doanh thu từ VN Pay (Cổng nạp)</p>
            <p class="text-2xl font-bold text-indigo-600 mt-1">{{ number_format($vnpayVnd) }} đ</p>
            <p class="text-xs text-gray-400 mt-2">
                {{ number_format($totalCount) }} giao dịch · {{ number_format($totalXu) }} KPoint đã cấp
            </p>
        </div>

        {{-- Cột 3: Doanh thu từ đại lý (tổng KNB x 1000) --}}
        <div class="bg-white shadow-sm rounded-lg p-5 border-t-4 border-amber-500">
            <div class="flex items-center justify-between">
                <p class="text-sm text-gray-500 font-medium">Doanh thu từ đại lý</p>
                <a href="{{ route('admin.agency-reports.index', ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}" class="text-xs text-indigo-600 hover:underline">Chi tiết &rarr;</a>
            </div>
            <p class="text-2xl font-bold text-amber-600 mt-1">{{ number_format($agencyVnd) }} đ</p>
            <p class="text-xs text-gray-400 mt-2">
                @if ($agencyOk)
                    {{ number_format($agencyKnb) }} KNB (×1.000 đ) · {{ number_format($agencyCount) }} GD ({{ count($officialAgencies) }} đại lý)
                @else
                    <span class="text-amber-700 italic">{{ $agencyError ?: 'Chưa có số liệu đại lý' }}</span>
                @endif
            </p>
        </div>
    </div>

    {{-- Biểu đồ theo ngày --}}
    <div class="bg-white shadow-sm rounded-lg p-4 sm:p-6 mb-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-semibold text-gray-800">Doanh thu theo ngày</h2>
            <span class="text-xs text-gray-400">Đơn vị: VNĐ</span>
        </div>
        <div class="relative h-60 sm:h-72">
            <canvas id="revenue-chart"></canvas>
        </div>
    </div>

    {{-- Phân rã theo phương thức & kênh --}}
    <div class="bg-white shadow-sm rounded-lg overflow-hidden">
        <div class="px-5 py-4 border-b flex flex-col sm:flex-row justify-between sm:items-center gap-2">
            <h2 class="font-semibold text-gray-800">Theo phương thức nạp & kênh bán</h2>
            <a href="{{ route('admin.agency-reports.index', ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}"
               class="text-xs text-indigo-600 hover:text-indigo-800 font-medium">
                Xem chi tiết báo cáo đại lý &rarr;
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500 text-left">
                <tr>
                    <th class="px-5 py-3">Phương thức / Kênh</th>
                    <th class="px-5 py-3 text-right">Số giao dịch</th>
                    <th class="px-5 py-3 text-right">Doanh thu (VND)</th>
                    <th class="px-5 py-3 text-right">KPoint / KNB đã cấp</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse ($byMethod as $row)
                    <tr>
                        <td class="px-5 py-3 font-medium">
                            {{ $methodLabels[$row->method] ?? $row->method }}
                            @if ($row->method === 'ctv')
                                <span class="text-xs text-amber-600 font-normal italic ml-1">(Không tính doanh thu)</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-right">{{ number_format($row->total_count) }}</td>
                        <td class="px-5 py-3 text-right @if ($row->method === 'ctv') text-gray-400 italic @endif">{{ number_format($row->total_vnd) }} đ</td>
                        <td class="px-5 py-3 text-right">{{ number_format($row->total_xu) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-6 text-center text-gray-400">Không có dữ liệu cổng nạp trong khoảng này.</td></tr>
                @endforelse

                {{-- Dòng đại lý tổng hợp --}}
                <tr class="bg-amber-50/70 border-t font-semibold">
                    <td class="px-5 py-3 text-amber-900">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                            Đại lý ({{ count($officialAgencies) }} đại lý chính thức)
                        </span>
                        <span class="text-xs text-amber-700 font-normal ml-1">(Quy đổi KNB ×1.000 đ)</span>
                    </td>
                    <td class="px-5 py-3 text-right text-amber-900">
                        @if ($agencyOk)
                            {{ number_format($agencyCount) }}
                        @else
                            <span class="text-xs text-gray-400 italic">--</span>
                        @endif
                    </td>
                    <td class="px-5 py-3 text-right text-amber-600 font-bold">
                        @if ($agencyOk)
                            {{ number_format($agencyVnd) }} đ
                        @else
                            <span class="text-xs text-gray-400 italic">--</span>
                        @endif
                    </td>
                    <td class="px-5 py-3 text-right text-amber-900">
                        @if ($agencyOk)
                            {{ number_format($agencyKnb) }}
                        @else
                            <span class="text-xs text-gray-400 italic">--</span>
                        @endif
                    </td>
                </tr>

                {{-- Chi tiết từng đại lý chính thức --}}
                @if ($agencyOk)
                    @foreach ($byOfficialAgency as $oa)
                        <tr class="bg-amber-50/20 text-xs">
                            <td class="px-5 py-2 pl-9 text-gray-600">
                                ↳ <span class="font-medium text-gray-800">{{ $oa['code'] }}</span>
                                @if (!empty($oa['name']) && $oa['name'] !== $oa['code'])
                                    <span class="text-gray-400">({{ $oa['name'] }})</span>
                                @endif
                            </td>
                            <td class="px-5 py-2 text-right text-gray-600">{{ number_format($oa['count']) }}</td>
                            <td class="px-5 py-2 text-right font-medium text-gray-800">{{ number_format($oa['vnd']) }} đ</td>
                            <td class="px-5 py-2 text-right text-gray-600">{{ number_format($oa['knb']) }}</td>
                        </tr>
                    @endforeach
                @endif
            </tbody>
            <tfoot class="bg-gray-50 border-t-2 font-semibold">
                <tr>
                    <td class="px-5 py-3 text-gray-900">Tổng cộng</td>
                    <td class="px-5 py-3 text-right text-gray-900">{{ number_format($totalCount + $agencyCount) }}</td>
                    <td class="px-5 py-3 text-right text-green-600 text-base">{{ number_format($totalRevenue) }} đ</td>
                    <td class="px-5 py-3 text-right text-gray-900">{{ number_format($totalXu + $agencyKnb) }}</td>
                </tr>
            </tfoot>
            </table>
        </div>
    </div>

    <script src="{{ asset('vendor/chartjs/chart.umd.js') }}"></script>
    <script>
        const isMobile = window.innerWidth < 640;
        new Chart(document.getElementById('revenue-chart'), {
            type: 'line',
            data: {
                labels: @json($chartData['labels']),
                datasets: [
                    {
                        label: 'Tổng doanh thu',
                        data: @json($chartData['total']),
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.05)',
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.25,
                        pointRadius: isMobile ? 2 : 3,
                    },
                    {
                        label: 'VNPay / Cổng nạp',
                        data: @json($chartData['vnpay']),
                        borderColor: '#4f46e5',
                        backgroundColor: 'transparent',
                        borderWidth: 2,
                        tension: 0.25,
                        pointRadius: isMobile ? 2 : 3,
                    },
                    {
                        label: 'Đại lý (quy đổi)',
                        data: @json($chartData['agency']),
                        borderColor: '#f59e0b',
                        backgroundColor: 'transparent',
                        borderWidth: 2,
                        tension: 0.25,
                        pointRadius: isMobile ? 2 : 3,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        labels: {
                            boxWidth: 12,
                            font: { size: isMobile ? 11 : 12 }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': ' + Number(context.parsed.y || 0).toLocaleString('vi-VN') + ' đ';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            font: { size: isMobile ? 10 : 12 },
                            callback: function(val) {
                                if (val >= 1000000) return (val / 1000000).toLocaleString('vi-VN') + ' tr';
                                if (val >= 1000) return (val / 1000).toLocaleString('vi-VN') + ' k';
                                return val.toLocaleString('vi-VN') + ' đ';
                            }
                        }
                    },
                    x: {
                        ticks: {
                            maxRotation: 0,
                            autoSkip: true,
                            maxTicksLimit: isMobile ? 6 : 14,
                            font: { size: isMobile ? 10 : 12 }
                        }
                    }
                }
            }
        });
    </script>
</x-admin-layout>

