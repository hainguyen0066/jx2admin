<x-admin-layout>
    <x-slot name="header">Quản lý nạp tiền & KNB</x-slot>

    {{-- Chỗ lọc nạp tiền: Chỉ có "Tất cả giao dịch" & "✍️ Danh sách giao dịch add KNB = tay tại CMS" --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div class="flex items-center gap-2 border-b border-gray-200 pb-2 w-full sm:w-auto">
            <a href="{{ route('admin.deposits.index') }}"
               class="px-4 py-2 rounded-lg text-sm font-semibold transition-all shadow-sm"
               style="{{ empty($source) ? 'background-color: #4f46e5; color: #ffffff;' : 'background-color: #ffffff; color: #374151; border: 1px solid #d1d5db;' }}">
                <span>Tất cả giao dịch</span>
            </a>

            <a href="{{ route('admin.deposits.index', ['source' => 'manual']) }}"
               class="px-4 py-2 rounded-lg text-sm font-semibold transition-all flex items-center gap-2 shadow-sm"
               style="{{ $source === 'manual' ? 'background-color: #d97706; color: #ffffff;' : 'background-color: #ffffff; color: #92400e; border: 1px solid #f59e0b;' }}">
                <span>✍️ Danh sách giao dịch add KNB = tay tại CMS</span>
                <span class="text-xs px-2 py-0.5 rounded-full font-bold"
                      style="{{ $source === 'manual' ? 'background-color: #92400e; color: #ffffff;' : 'background-color: #fef3c7; color: #92400e;' }}">
                    {{ number_format($manualCount) }} giao dịch
                </span>
            </a>
        </div>

        @if (! auth('admin')->user()?->isSupport())
            <a href="{{ route('admin.deposits.create') }}" class="btn btn-primary">
                + Nạp tiền cho user
            </a>
        @endif
    </div>

    {{-- 3 Thẻ thống kê khi đang chọn chỗ lọc "✍️ Danh sách giao dịch add KNB = tay tại CMS" --}}
    @if ($source === 'manual')

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <div class="bg-white shadow-sm rounded-lg p-4 border border-gray-200">
                <p class="text-xs text-gray-500 font-medium uppercase tracking-wider">Tổng giao dịch nạp tay tại CMS</p>
                <p class="text-2xl font-bold text-gray-900 mt-1">
                    {{ number_format($manualCount) }} <span class="text-sm font-normal text-gray-500">lần nạp</span>
                </p>
                <p class="text-xs text-gray-500 mt-1">Tổng tiền: <strong class="text-emerald-600 font-mono text-sm">{{ number_format($manualAmountTotal) }} đ</strong></p>
            </div>
            <div class="bg-amber-50/60 shadow-sm rounded-lg p-4 border border-amber-200">
                <p class="text-xs text-amber-800 font-semibold uppercase tracking-wider">Tổng KNB nạp tay (Vàng)</p>
                <p class="text-2xl font-extrabold text-amber-700 mt-1">
                    {{ number_format($manualGoldTotal) }} <span class="text-sm font-bold text-amber-600">KNB</span>
                </p>
                <p class="text-xs text-amber-700 mt-1">Cộng thẳng vào tài khoản game của user</p>
            </div>
            <div class="bg-blue-50/60 shadow-sm rounded-lg p-4 border border-blue-200">
                <p class="text-xs text-blue-800 font-semibold uppercase tracking-wider">Tổng KPoint nạp tay</p>
                <p class="text-2xl font-extrabold text-blue-700 mt-1">
                    {{ number_format($manualPointTotal) }} <span class="text-sm font-bold text-blue-600">Point</span>
                </p>
                <p class="text-xs text-blue-700 mt-1">Cộng vào ví web để user tự đổi KNB</p>
            </div>
        </div>
    @endif

    {{-- Bộ lọc tìm kiếm --}}
    <div class="mb-4">
        <form method="GET" action="{{ route('admin.deposits.index') }}" class="flex flex-wrap items-center gap-2">
            @if ($source)
                <input type="hidden" name="source" value="{{ $source }}">
            @endif

            <input type="date" name="from" value="{{ request('from') }}" class="rounded-md border-gray-300 shadow-sm text-sm" title="Từ ngày">
            <span class="text-gray-400 text-sm">đến</span>
            <input type="date" name="to" value="{{ request('to') }}" class="rounded-md border-gray-300 shadow-sm text-sm" title="Đến ngày">

            <select name="type" class="rounded-md border-gray-300 shadow-sm text-sm">
                <option value="all">Tất cả loại tiền</option>
                <option value="xu" @selected($type === 'xu')>Nạp KPoint</option>
                <option value="gold" @selected($type === 'gold')>Nạp vàng (KNB)</option>
            </select>

            <select name="method" class="rounded-md border-gray-300 shadow-sm text-sm">
                <option value="all">Tất cả phương thức</option>
                @foreach ($methods as $value => $label)
                    <option value="{{ $value }}" @selected($method === $value)>{{ $label }}</option>
                @endforeach
            </select>

            <select name="status" class="rounded-md border-gray-300 shadow-sm text-sm">
                <option value="completed" @selected($status === 'completed')>Hoàn tất</option>
                <option value="all" @selected($status === 'all')>Tất cả trạng thái</option>
                <option value="pending" @selected($status === 'pending')>Chờ xử lý</option>
                <option value="failed" @selected($status === 'failed')>Thất bại</option>
            </select>

            <input type="text" name="q" value="{{ request('q') }}" placeholder="Tài khoản / SĐT / Email..."
                   class="rounded-md border-gray-300 shadow-sm text-sm w-48">
            <button type="submit" class="btn btn-dark">Lọc</button>

            @if (request()->hasAny(['from', 'to', 'type', 'method', 'status', 'q']))
                <a href="{{ route('admin.deposits.index', array_filter(['source' => $source])) }}" class="btn btn-secondary text-xs">Xoá lọc</a>
            @endif
        </form>
    </div>

    {{-- Bảng danh sách giao dịch nạp --}}
    <div class="bg-white shadow-sm rounded-lg overflow-x-auto border border-gray-200">
        <table class="w-full text-sm">
            <thead class="{{ $source === 'manual' ? 'bg-amber-50/70 text-amber-900 border-b border-amber-200' : 'bg-gray-50 text-gray-500 border-b border-gray-200' }} text-left text-xs uppercase tracking-wider font-semibold">
                <tr>
                    <th class="px-4 py-3">#</th>
                    <th class="px-4 py-3">Thời gian</th>
                    <th class="px-4 py-3">Tài khoản</th>
                    <th class="px-4 py-3">Loại tiền</th>
                    <th class="px-4 py-3">Phương thức</th>
                    <th class="px-4 py-3 text-right">Số tiền</th>
                    <th class="px-4 py-3 text-right">KM</th>
                    <th class="px-4 py-3 text-right">KPoint / KNB nhận</th>
                    <th class="px-4 py-3">Nội dung ghi chú</th>
                    <th class="px-4 py-3">{{ $source === 'manual' ? 'Admin đã add' : 'Người xử lý' }}</th>
                    <th class="px-4 py-3">Trạng thái</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($deposits as $deposit)
                    <tr class="hover:bg-amber-50/30 transition-colors {{ $deposit->type === 'gold' ? 'bg-amber-50/40' : '' }}">
                        <td class="px-4 py-3 text-gray-400 font-mono text-xs">{{ $deposit->id }}</td>
                        <td class="px-4 py-3 text-gray-500 whitespace-nowrap text-xs">{{ $deposit->created_at->format('d/m/Y H:i:s') }}</td>
                        <td class="px-4 py-3">
                            @if ($deposit->user)
                                <a href="{{ route('admin.users.show', $deposit->user) }}" class="text-indigo-600 font-medium hover:underline">
                                    {{ $deposit->user->username ?: $deposit->account }}
                                </a>
                            @else
                                <span class="font-medium text-gray-800">{{ $deposit->account }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            @if ($deposit->type === 'gold')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-amber-200 text-amber-900 border border-amber-300">
                                    🪙 Nạp vàng (KNB)
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-blue-100 text-blue-800 border border-blue-200">
                                    Nạp KPoint
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $deposit->method === 'ctv' ? 'bg-orange-100 text-orange-800' : 'bg-gray-100 text-gray-700' }}">
                                {{ \App\Models\Deposit::METHODS[$deposit->method] ?? $deposit->method }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right font-medium text-emerald-600 whitespace-nowrap font-mono">{{ number_format($deposit->amount) }} đ</td>
                        <td class="px-4 py-3 text-right font-mono">{{ $deposit->promotion_percent }}%</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            @if ($deposit->type === 'gold')
                                <span class="font-bold text-amber-700 bg-amber-100 px-2 py-0.5 rounded border border-amber-300 font-mono">
                                    {{ number_format($deposit->amount_received) }} KNB
                                </span>
                            @else
                                <span class="font-bold text-blue-700 bg-blue-50 px-2 py-0.5 rounded border border-blue-200 font-mono">
                                    {{ number_format($deposit->amount_received) }} Point
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-600 text-xs max-w-xs truncate" title="{{ $deposit->note }}">{{ $deposit->note ?? '—' }}</td>
                        <td class="px-4 py-3 text-gray-800 text-xs whitespace-nowrap">
                            @if ($deposit->processedBy)
                                <span class="font-semibold text-indigo-700">{{ $deposit->processedBy->name }}</span>
                                <span class="text-[10px] text-gray-400 block font-normal">({{ $deposit->processedBy->username }})</span>
                            @else
                                <span class="text-gray-400 italic">Hệ thống</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap"><x-deposit-status :status="$deposit->status" /></td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="px-4 py-6 text-center text-gray-400">Không có giao dịch nào phù hợp.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $deposits->links() }}</div>
</x-admin-layout>
