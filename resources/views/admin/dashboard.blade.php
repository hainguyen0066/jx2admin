<x-admin-layout>
    <x-slot name="header">Tổng quan hệ thống</x-slot>

    {{-- KHỐI 1: THỐNG KÊ DOANH THU --}}
    <div class="mb-8">
        <div class="flex items-center justify-between mb-3">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-6 bg-emerald-500 rounded-sm inline-block"></span>
                <h2 class="text-base font-bold text-gray-800">Thống kê Doanh thu</h2>
            </div>
            <a href="{{ route('admin.reports.index') }}" class="btn-xs btn-xs-primary">
                Xem báo cáo chi tiết →
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {{-- Doanh thu hôm nay --}}
            <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-5 flex flex-col justify-between hover:shadow-md transition">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-400">Doanh thu hôm nay</p>
                        <p class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($todayRevenue) }} VNĐ</p>
                        <p class="text-xs font-medium text-emerald-700/80 mt-1">(~ {{ number_format($todayPoints) }} KPoint)</p>
                    </div>
                    <div class="p-2.5 rounded-lg bg-emerald-50 text-emerald-600">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-gray-50 flex items-center justify-between text-xs text-gray-500">
                    <span>Hôm qua: <strong class="text-gray-700">{{ number_format($yesterdayRevenue) }} VNĐ</strong> <span class="text-gray-400 text-[11px]">(~{{ number_format($yesterdayPoints) }} KPoint)</span></span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-semibold">{{ $todayDepositsCount }} lượt nạp</span>
                </div>
            </div>

            {{-- Doanh thu 7 ngày qua --}}
            <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-5 flex flex-col justify-between hover:shadow-md transition">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-400">Doanh thu 7 ngày qua</p>
                        <p class="text-2xl font-bold text-indigo-600 mt-1">{{ number_format($last7DaysRevenue) }} VNĐ</p>
                        <p class="text-xs font-medium text-indigo-700/80 mt-1">(~ {{ number_format($last7DaysPoints) }} KPoint)</p>
                    </div>
                    <div class="p-2.5 rounded-lg bg-indigo-50 text-indigo-600">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18 9 11.25l4.306 4.306a11.95 11.95 0 0 1 5.814-5.518l2.74-1.22m0 0-5.94-2.281m5.94 2.28-2.28 5.941" />
                        </svg>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-gray-50 flex items-center justify-between text-xs text-gray-500">
                    <span>Giai đoạn: 7 ngày gần đây</span>
                    <span class="text-indigo-600 font-medium">Xu hướng tuần</span>
                </div>
            </div>

            {{-- Doanh thu tháng này --}}
            <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-5 flex flex-col justify-between hover:shadow-md transition">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-400">Doanh thu tháng này</p>
                        <p class="text-2xl font-bold text-blue-600 mt-1">{{ number_format($thisMonthRevenue) }} VNĐ</p>
                        <p class="text-xs font-medium text-blue-700/80 mt-1">(~ {{ number_format($thisMonthPoints) }} KPoint)</p>
                    </div>
                    <div class="p-2.5 rounded-lg bg-blue-50 text-blue-600">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.253M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                        </svg>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-gray-50 flex items-center justify-between text-xs text-gray-500">
                    <span>Tháng {{ now()->format('m/Y') }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 font-semibold">{{ $thisMonthDepositsCount }} lượt nạp</span>
                </div>
            </div>

            {{-- Tổng doanh thu --}}
            <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-5 flex flex-col justify-between hover:shadow-md transition">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-400">Tổng doanh thu toàn hệ thống</p>
                        <p class="text-2xl font-bold text-gray-900 mt-1">{{ number_format($totalRevenue) }} VNĐ</p>
                        <p class="text-xs font-medium text-purple-700/80 mt-1">(~ {{ number_format($totalPoints) }} KPoint)</p>
                    </div>
                    <div class="p-2.5 rounded-lg bg-purple-50 text-purple-600">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375m16.5 5.625c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125m16.5 5.625c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125" />
                        </svg>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-gray-50 flex items-center justify-between text-xs text-gray-500">
                    <span>Tổng số giao dịch:</span>
                    <strong class="text-gray-800">{{ number_format($totalDepositsCount) }} lượt</strong>
                </div>
            </div>
        </div>
    </div>

    {{-- KHỐI 2: THỐNG KÊ ACCOUNT TẠO MỚI --}}
    <div class="mb-8">
        <div class="flex items-center justify-between mb-3">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-6 bg-indigo-500 rounded-sm inline-block"></span>
                <h2 class="text-base font-bold text-gray-800">Thống kê Số Account tạo mới</h2>
            </div>
            <a href="{{ route('admin.users.index') }}" class="btn-xs btn-xs-primary">
                Quản lý người dùng →
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {{-- Account mới hôm nay --}}
            <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-5 flex flex-col justify-between hover:shadow-md transition">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-400">Account tạo mới hôm nay</p>
                        <p class="text-2xl font-bold text-indigo-600 mt-1">{{ number_format($todayUsers) }}</p>
                    </div>
                    <div class="p-2.5 rounded-lg bg-indigo-50 text-indigo-600">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z" />
                        </svg>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-gray-50 flex items-center justify-between text-xs text-gray-500">
                    <span>Hôm qua: <strong class="text-gray-700">{{ number_format($yesterdayUsers) }}</strong></span>
                    @php $userDiff = $todayUsers - $yesterdayUsers; @endphp
                    @if ($userDiff > 0)
                        <span class="text-emerald-600 font-semibold">↑ +{{ $userDiff }}</span>
                    @elseif ($userDiff < 0)
                        <span class="text-red-500 font-semibold">↓ {{ $userDiff }}</span>
                    @else
                        <span class="text-gray-400 font-medium">= Ngang hôm qua</span>
                    @endif
                </div>
            </div>

            {{-- Account mới 7 ngày qua --}}
            <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-5 flex flex-col justify-between hover:shadow-md transition">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-400">Account mới 7 ngày qua</p>
                        <p class="text-2xl font-bold text-sky-600 mt-1">{{ number_format($last7DaysUsers) }}</p>
                    </div>
                    <div class="p-2.5 rounded-lg bg-sky-50 text-sky-600">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                        </svg>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-gray-50 flex items-center justify-between text-xs text-gray-500">
                    <span>Trung bình mỗi ngày:</span>
                    <strong class="text-gray-800">{{ number_format(round($last7DaysUsers / 7)) }}/ngày</strong>
                </div>
            </div>

            {{-- Account mới tháng này --}}
            <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-5 flex flex-col justify-between hover:shadow-md transition">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-400">Account mới tháng này</p>
                        <p class="text-2xl font-bold text-amber-600 mt-1">{{ number_format($thisMonthUsers) }}</p>
                    </div>
                    <div class="p-2.5 rounded-lg bg-amber-50 text-amber-600">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5h1.5m-1.5 3h1.5m-7.5 3h7.5m-7.5 3h7.5m3-9h3.375c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 0 1-2.25 2.25M16.5 7.5V18a2.25 2.25 0 0 0 2.25 2.25M16.5 7.5V4.875c0-.621-.504-1.125-1.125-1.125H4.125C3.504 3.75 3 4.254 3 4.875V18a2.25 2.25 0 0 0 2.25 2.25h13.5M6 7.5h3v3H6v-3Z" />
                        </svg>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-gray-50 flex items-center justify-between text-xs text-gray-500">
                    <span>Tháng {{ now()->format('m/Y') }}</span>
                    <span class="text-amber-700 font-semibold">{{ number_format(round(($thisMonthUsers / max(1, $totalUsers)) * 100, 1)) }}% tổng user</span>
                </div>
            </div>

            {{-- Tổng số account --}}
            <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-5 flex flex-col justify-between hover:shadow-md transition">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-400">Tổng số tài khoản</p>
                        <p class="text-2xl font-bold text-gray-800 mt-1">{{ number_format($totalUsers) }}</p>
                    </div>
                    <div class="p-2.5 rounded-lg bg-gray-100 text-gray-700">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                        </svg>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-gray-50 flex items-center justify-between text-xs text-gray-500">
                    <span>Bài viết: <strong class="text-gray-700">{{ number_format($totalPosts) }}</strong></span>
                    <span class="inline-flex items-center gap-1 font-semibold text-amber-700 bg-amber-50 px-2 py-0.5 rounded">
                        📌 {{ number_format($pinnedPosts) }} ghim
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- BỘ LỌC CHỌN THÁNG CHO BIỂU ĐỒ & THỐNG KÊ --}}
    <div class="mb-6 bg-white p-4 rounded-lg shadow-sm border border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="p-2.5 rounded-lg bg-emerald-50 text-emerald-600">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                </svg>
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Xem biểu đồ chi tiết theo tháng</p>
                <h3 class="text-base font-bold text-gray-800">
                    Tháng {{ $targetMonthDate->format('m/Y') }} — {{ $daysInMonth }} ngày (từ 01/{{ $targetMonthDate->format('m') }} đến {{ sprintf('%02d', $daysInMonth) }}/{{ $targetMonthDate->format('m') }})
                </h3>
            </div>
        </div>

        <div class="flex items-center gap-3 flex-wrap">
            <span class="inline-flex items-center gap-1.5 text-xs text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-1.5 rounded-lg font-semibold">
                Doanh thu: {{ number_format($selectedMonthRevenue) }} VNĐ <span class="text-emerald-600/80 font-normal">(~ {{ number_format($selectedMonthPoints) }} KPoint)</span>
            </span>
            <span class="inline-flex items-center gap-1.5 text-xs text-indigo-700 bg-indigo-50 border border-indigo-200 px-3 py-1.5 rounded-lg font-semibold">
                Account mới: {{ number_format($selectedMonthUsers) }} user
            </span>

            <form method="GET" action="{{ route('admin.dashboard') }}" class="flex items-center gap-2">
                <label for="month-select" class="text-xs font-semibold text-gray-600 whitespace-nowrap">Chọn tháng:</label>
                <select id="month-select" name="month" onchange="this.form.submit()"
                        class="text-xs border-gray-300 rounded-lg shadow-xs focus:ring-emerald-500 focus:border-emerald-500 py-1.5 px-3 bg-gray-50 font-semibold text-gray-700 cursor-pointer hover:bg-gray-100 transition">
                    @foreach($availableMonths as $val => $name)
                        <option value="{{ $val }}" {{ $selectedMonth === $val ? 'selected' : '' }}>
                            {{ $name }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    {{-- KHỐI 3: BIỂU ĐỒ XU HƯỚNG THEO THÁNG (30 NGÀY) / 14 NGÀY / 12 THÁNG --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        {{-- Biểu đồ Doanh thu --}}
        <div class="bg-white shadow-sm border border-gray-100 rounded-lg p-4 sm:p-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-4 gap-2">
                <h3 class="font-semibold text-gray-800 flex items-center gap-2 text-sm sm:text-base">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span>
                    <span id="revenue-chart-title">Doanh thu Tháng {{ $targetMonthDate->format('m/Y') }} ({{ $daysInMonth }} ngày)</span>
                </h3>
                <div class="inline-flex rounded-lg bg-gray-100 p-0.5 text-xs font-medium w-full sm:w-auto overflow-x-auto">
                    <button type="button" id="btn-rev-month" onclick="switchRevenueChart('month')"
                            class="flex-1 sm:flex-none text-center px-2.5 py-1 rounded-md bg-white text-gray-800 shadow-xs font-semibold transition shrink-0">
                        Tháng {{ $targetMonthDate->format('m') }} ({{ $daysInMonth }} ngày)
                    </button>
                    <button type="button" id="btn-rev-14d" onclick="switchRevenueChart('daily14')"
                            class="flex-1 sm:flex-none text-center px-2.5 py-1 rounded-md text-gray-500 hover:text-gray-800 transition shrink-0">
                        14 ngày
                    </button>
                    <button type="button" id="btn-rev-12m" onclick="switchRevenueChart('monthly')"
                            class="flex-1 sm:flex-none text-center px-2.5 py-1 rounded-md text-gray-500 hover:text-gray-800 transition shrink-0">
                        12 tháng
                    </button>
                </div>
            </div>
            <div class="relative h-60 sm:h-72">
                <canvas id="revenue-chart"></canvas>
            </div>
        </div>

        {{-- Biểu đồ Account tạo mới --}}
        <div class="bg-white shadow-sm border border-gray-100 rounded-lg p-4 sm:p-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-4 gap-2">
                <h3 class="font-semibold text-gray-800 flex items-center gap-2 text-sm sm:text-base">
                    <span class="w-2.5 h-2.5 rounded-full bg-indigo-500 shrink-0"></span>
                    <span id="users-chart-title">Account tạo mới Tháng {{ $targetMonthDate->format('m/Y') }} ({{ $daysInMonth }} ngày)</span>
                </h3>
                <div class="inline-flex rounded-lg bg-gray-100 p-0.5 text-xs font-medium w-full sm:w-auto overflow-x-auto">
                    <button type="button" id="btn-users-month" onclick="switchUsersChart('month')"
                            class="flex-1 sm:flex-none text-center px-2.5 py-1 rounded-md bg-white text-gray-800 shadow-xs font-semibold transition shrink-0">
                        Tháng {{ $targetMonthDate->format('m') }} ({{ $daysInMonth }} ngày)
                    </button>
                    <button type="button" id="btn-users-14d" onclick="switchUsersChart('daily14')"
                            class="flex-1 sm:flex-none text-center px-2.5 py-1 rounded-md text-gray-500 hover:text-gray-800 transition shrink-0">
                        14 ngày
                    </button>
                    <button type="button" id="btn-users-12m" onclick="switchUsersChart('monthly')"
                            class="flex-1 sm:flex-none text-center px-2.5 py-1 rounded-md text-gray-500 hover:text-gray-800 transition shrink-0">
                        12 tháng
                    </button>
                </div>
            </div>
            <div class="relative h-60 sm:h-72">
                <canvas id="users-chart"></canvas>
            </div>
        </div>
    </div>

    {{-- KHỐI 4: HAI BẢNG DỮ LIỆU GẦN NHẤT --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Bảng Account tạo mới gần nhất --}}
        <div class="bg-white shadow-sm border border-gray-100 rounded-lg overflow-hidden">
            <div class="px-5 py-4 border-b flex items-center justify-between">
                <h2 class="font-semibold text-gray-800 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                    Tài khoản mới tạo gần nhất
                </h2>
                <a href="{{ route('admin.users.index') }}" class="btn-xs btn-xs-primary">Xem tất cả</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-500 text-left">
                        <tr>
                            <th class="px-4 py-3">Tài khoản</th>
                            <th class="px-4 py-3">Họ tên</th>
                            <th class="px-4 py-3">Ngày tạo</th>
                            <th class="px-4 py-3">Trạng thái</th>
                            <th class="px-4 py-3 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($latestUsers as $user)
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-800">{{ $user->username }}</div>
                                    @if ($user->email)
                                        <div class="text-xs text-gray-400">{{ $user->email }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-gray-600">{{ $user->name }}</td>
                                <td class="px-4 py-3 text-gray-500 whitespace-nowrap">{{ $user->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3">
                                    @if ($user->status === 'active')
                                        <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-700">Hoạt động</span>
                                    @else
                                        <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-700">Đã khoá</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.users.show', $user) }}" class="btn-xs btn-xs-primary">
                                        Chi tiết
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-6 text-center text-gray-400">Chưa có người dùng nào.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Bảng Giao dịch nạp gần nhất --}}
        <div class="bg-white shadow-sm border border-gray-100 rounded-lg overflow-hidden">
            <div class="px-5 py-4 border-b flex items-center justify-between">
                <h2 class="font-semibold text-gray-800 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    Giao dịch nạp gần nhất
                </h2>
                <a href="{{ route('admin.deposits.index') }}" class="btn-xs btn-xs-primary">Xem tất cả</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-500 text-left">
                        <tr>
                            <th class="px-4 py-3">Thời gian</th>
                            <th class="px-4 py-3">Tài khoản</th>
                            <th class="px-4 py-3 text-right">Số tiền</th>
                            <th class="px-4 py-3 text-right">KPoint</th>
                            <th class="px-4 py-3">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($latestDeposits as $deposit)
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="px-4 py-3 text-gray-500 whitespace-nowrap">{{ $deposit->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-800">{{ $deposit->account }}</div>
                                    <div class="text-xs text-gray-400">{{ \App\Models\Deposit::METHODS[$deposit->method] ?? $deposit->method }}</div>
                                </td>
                                <td class="px-4 py-3 text-right font-medium text-emerald-600 whitespace-nowrap">{{ number_format($deposit->amount) }} VNĐ</td>
                                <td class="px-4 py-3 text-right text-gray-700 whitespace-nowrap">{{ number_format($deposit->amount_received) }}</td>
                                <td class="px-4 py-3">
                                    <x-deposit-status :status="$deposit->status" />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-6 text-center text-gray-400">Chưa có giao dịch nào.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Script khởi tạo 2 biểu đồ Chart.js (hỗ trợ hiển thị tất cả các ngày trong tháng, 14 ngày, 12 tháng) --}}
    <script src="{{ asset('vendor/chartjs/chart.umd.js') }}"></script>
    <script>
        // Dữ liệu tất cả các ngày trong tháng được chọn (vd: 30 ngày Tháng 9)
        const chartMonthDaysLabels = @json($chartMonthDaysLabels);
        const chartMonthDaysRevenue = @json($chartMonthDaysRevenue);
        const chartMonthDaysUsers = @json($chartMonthDaysUsers);

        // Dữ liệu 14 ngày qua
        const chartDailyLabels = @json($chartDailyLabels);
        const chartDailyRevenue = @json($chartDailyRevenue);
        const chartDailyUsers = @json($chartDailyUsers);

        // Dữ liệu 12 tháng gần nhất
        const chartMonthLabels = @json($chartMonthLabels);
        const chartMonthRevenue = @json($chartMonthRevenue);
        const chartMonthUsers = @json($chartMonthUsers);

        let revenueChart = null;
        let usersChart = null;

        const activeClass = 'px-2.5 py-1 rounded-md bg-white text-gray-800 shadow-xs font-semibold transition';
        const inactiveClass = 'px-2.5 py-1 rounded-md text-gray-500 hover:text-gray-800 transition';

        function switchRevenueChart(mode) {
            const btnMonth = document.getElementById('btn-rev-month');
            const btn14d = document.getElementById('btn-rev-14d');
            const btn12m = document.getElementById('btn-rev-12m');
            const title = document.getElementById('revenue-chart-title');

            if (!revenueChart) return;

            btnMonth.className = inactiveClass;
            btn14d.className = inactiveClass;
            btn12m.className = inactiveClass;

            if (mode === 'month') {
                btnMonth.className = activeClass;
                title.textContent = 'Doanh thu Tháng {{ $targetMonthDate->format("m/Y") }} ({{ $daysInMonth }} ngày)';
                revenueChart.data.labels = chartMonthDaysLabels;
                revenueChart.data.datasets[0].data = chartMonthDaysRevenue;
            } else if (mode === 'daily14') {
                btn14d.className = activeClass;
                title.textContent = 'Doanh thu (14 ngày qua)';
                revenueChart.data.labels = chartDailyLabels;
                revenueChart.data.datasets[0].data = chartDailyRevenue;
            } else {
                btn12m.className = activeClass;
                title.textContent = 'Doanh thu theo tháng (12 tháng gần nhất)';
                revenueChart.data.labels = chartMonthLabels;
                revenueChart.data.datasets[0].data = chartMonthRevenue;
            }
            revenueChart.update();
        }

        function switchUsersChart(mode) {
            const btnMonth = document.getElementById('btn-users-month');
            const btn14d = document.getElementById('btn-users-14d');
            const btn12m = document.getElementById('btn-users-12m');
            const title = document.getElementById('users-chart-title');

            if (!usersChart) return;

            btnMonth.className = inactiveClass;
            btn14d.className = inactiveClass;
            btn12m.className = inactiveClass;

            if (mode === 'month') {
                btnMonth.className = activeClass;
                title.textContent = 'Account tạo mới Tháng {{ $targetMonthDate->format("m/Y") }} ({{ $daysInMonth }} ngày)';
                usersChart.data.labels = chartMonthDaysLabels;
                usersChart.data.datasets[0].data = chartMonthDaysUsers;
            } else if (mode === 'daily14') {
                btn14d.className = activeClass;
                title.textContent = 'Account tạo mới (14 ngày qua)';
                usersChart.data.labels = chartDailyLabels;
                usersChart.data.datasets[0].data = chartDailyUsers;
            } else {
                btn12m.className = activeClass;
                title.textContent = 'Account tạo mới theo tháng (12 tháng gần nhất)';
                usersChart.data.labels = chartMonthLabels;
                usersChart.data.datasets[0].data = chartMonthUsers;
            }
            usersChart.update();
        }

        document.addEventListener('DOMContentLoaded', function () {
            const isMobile = window.innerWidth < 640;

            // 1. Biểu đồ Doanh thu (Emerald) - Mặc định vẽ tất cả các ngày trong tháng (vd: 30 ngày Tháng 9)
            const revCtx = document.getElementById('revenue-chart');
            if (revCtx) {
                revenueChart = new Chart(revCtx, {
                    type: 'line',
                    data: {
                        labels: chartMonthDaysLabels,
                        datasets: [{
                            label: 'Doanh thu (VNĐ)',
                            data: chartMonthDaysRevenue,
                            borderColor: '#059669',
                            backgroundColor: 'rgba(5, 150, 105, 0.08)',
                            borderWidth: 2.5,
                            fill: true,
                            tension: 0.25,
                            pointBackgroundColor: '#059669',
                            pointRadius: isMobile ? 2 : 3,
                            pointHoverRadius: 5,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return 'Doanh thu: ' + Number(context.raw).toLocaleString('vi-VN') + ' VNĐ';
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: { color: '#f3f4f6' },
                                ticks: {
                                    font: { size: isMobile ? 10 : 12 },
                                    callback: function(val) {
                                        if (val >= 1000000) return (val / 1000000).toLocaleString('vi-VN') + ' tr';
                                        if (val >= 1000) return (val / 1000).toLocaleString('vi-VN') + ' k';
                                        return val + ' VNĐ';
                                    }
                                }
                            },
                            x: {
                                grid: { display: false },
                                ticks: {
                                    maxRotation: 0,
                                    autoSkip: true,
                                    maxTicksLimit: isMobile ? 6 : 16,
                                    font: { size: isMobile ? 10 : 12 }
                                }
                            }
                        }
                    }
                });
            }

            // 2. Biểu đồ Account tạo mới (Indigo bar) - Mặc định vẽ tất cả các ngày trong tháng (vd: 30 ngày Tháng 9)
            const userCtx = document.getElementById('users-chart');
            if (userCtx) {
                usersChart = new Chart(userCtx, {
                    type: 'bar',
                    data: {
                        labels: chartMonthDaysLabels,
                        datasets: [{
                            label: 'Account tạo mới',
                            data: chartMonthDaysUsers,
                            backgroundColor: 'rgba(79, 70, 229, 0.75)',
                            hoverBackgroundColor: 'rgba(79, 70, 229, 1)',
                            borderRadius: 4,
                            maxBarThickness: isMobile ? 16 : 24,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return 'Account mới: ' + Number(context.raw).toLocaleString('vi-VN');
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: { color: '#f3f4f6' },
                                ticks: {
                                    precision: 0,
                                    font: { size: isMobile ? 10 : 12 },
                                    callback: function(val) {
                                        return val.toLocaleString('vi-VN');
                                    }
                                }
                            },
                            x: {
                                grid: { display: false },
                                ticks: {
                                    maxRotation: 0,
                                    autoSkip: true,
                                    maxTicksLimit: isMobile ? 6 : 16,
                                    font: { size: isMobile ? 10 : 12 }
                                }
                            }
                        }
                    }
                });
            }
        });
    </script>
</x-admin-layout>
