<x-admin-layout>
    <x-slot name="header">Quản lý Giải Kẹt / Kick Game</x-slot>

    <div class="mb-5">
        <h2 class="text-xl font-bold text-gray-900">Quản lý Giải Kẹt & Kick Game</h2>
        <p class="text-xs text-gray-500 mt-0.5">Theo dõi lịch sử giải kẹt nhân vật (tài khoản đang sử dụng / đang đăng nhập ở nơi khác) của người chơi.</p>
    </div>

    {{-- Thống kê tổng quan --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 mb-5">
        <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-100">
            <div class="text-xs font-medium text-gray-500 uppercase tracking-wider">Tổng lệnh kick</div>
            <div class="text-2xl font-bold text-gray-900 mt-1">{{ number_format($stats['total']) }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow-sm border border-emerald-100 bg-emerald-50/20">
            <div class="text-xs font-medium text-emerald-700 uppercase tracking-wider">Đã kick thành công</div>
            <div class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($stats['success']) }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow-sm border border-amber-100 bg-amber-50/20">
            <div class="text-xs font-medium text-amber-700 uppercase tracking-wider">Đang xử lý</div>
            <div class="text-2xl font-bold text-amber-600 mt-1">{{ number_format($stats['pending']) }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow-sm border border-rose-100 bg-rose-50/20">
            <div class="text-xs font-medium text-rose-700 uppercase tracking-wider">Không thành công</div>
            <div class="text-2xl font-bold text-rose-600 mt-1">{{ number_format($stats['failed']) }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow-sm border border-indigo-100 bg-indigo-50/20 col-span-2 sm:col-span-1">
            <div class="text-xs font-medium text-indigo-700 uppercase tracking-wider">Thực hiện hôm nay</div>
            <div class="text-2xl font-bold text-indigo-600 mt-1">{{ number_format($stats['today']) }}</div>
        </div>
    </div>

    {{-- Bộ lọc --}}
    <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-100 mb-5">
        <form method="GET" action="{{ route('admin.game-kicks.index') }}" class="flex flex-wrap items-center gap-2.5">
            <div class="flex items-center gap-1.5 w-full sm:w-auto">
                <input type="date" name="from" value="{{ request('from') }}" class="w-full sm:w-auto rounded-md border-gray-300 shadow-sm text-sm" title="Từ ngày">
                <span class="text-gray-400 text-sm">đến</span>
                <input type="date" name="to" value="{{ request('to') }}" class="w-full sm:w-auto rounded-md border-gray-300 shadow-sm text-sm" title="Đến ngày">
            </div>

            <select name="type" class="w-full sm:w-auto rounded-md border-gray-300 shadow-sm text-sm">
                <option value="">Tất cả loại</option>
                <option value="account" @selected(request('type') === 'account')>Theo tài khoản</option>
                <option value="role" @selected(request('type') === 'role')>Theo nhân vật</option>
            </select>

            <select name="code" class="w-full sm:w-auto rounded-md border-gray-300 shadow-sm text-sm">
                <option value="">Tất cả trạng thái</option>
                <option value="1" @selected(request('code') === '1')>Đã kick (Thành công)</option>
                <option value="0" @selected(request('code') === '0')>Đang xử lý (Pending)</option>
                <option value="2" @selected(request('code') === '2')>Không thành công / Offline</option>
            </select>

            <input type="text" name="q" value="{{ request('q') }}" placeholder="Tài khoản, nhân vật, người kick..."
                   class="rounded-md border-gray-300 shadow-sm text-sm w-full sm:w-60">

            <button type="submit" class="btn btn-dark w-full sm:w-auto">Lọc dữ liệu</button>
            @if (request()->hasAny(['from', 'to', 'type', 'code', 'q']))
                <a href="{{ route('admin.game-kicks.index') }}" class="text-sm text-gray-500 hover:text-gray-800 ml-1 text-center sm:text-left py-1 w-full sm:w-auto">Xóa lọc</a>
            @endif
        </form>
    </div>

    {{-- Bảng dữ liệu log --}}
    <div class="bg-white shadow-sm rounded-lg border border-gray-200 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-left border-b border-gray-200">
                <tr>
                    <th class="px-4 py-3 font-semibold">#</th>
                    <th class="px-4 py-3 font-semibold">Thời gian</th>
                    <th class="px-4 py-3 font-semibold">Tài khoản kick</th>
                    <th class="px-4 py-3 font-semibold">Nhân vật</th>
                    <th class="px-4 py-3 font-semibold">Người thực hiện</th>
                    <th class="px-4 py-3 font-semibold">Trạng thái</th>
                    <th class="px-4 py-3 font-semibold">Mã kết quả</th>
                    <th class="px-4 py-3 font-semibold">Thông báo từ GameServer</th>
                    <th class="px-4 py-3 font-semibold">Lý do</th>
                    <th class="px-4 py-3 font-semibold text-right"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($logs as $log)
                    <tr class="hover:bg-gray-50/60 transition">
                        <td class="px-4 py-3 text-gray-400 font-mono text-xs">{{ $log->id }}</td>
                        <td class="px-4 py-3 text-gray-500 whitespace-nowrap text-xs">
                            {{ $log->created_at->format('d/m/Y H:i:s') }}
                        </td>
                        <td class="px-4 py-3">
                            <span class="font-semibold text-gray-900">{{ $log->name }}</span>
                            @if ($log->user)
                                <a href="{{ route('admin.users.show', $log->user) }}" class="block text-xs text-indigo-600 hover:underline">
                                    Hồ sơ user #{{ $log->user_id }}
                                </a>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-700 whitespace-nowrap">
                            {{ $log->role_name ?: '—' }}
                            @if ($log->gs_id)
                                <span class="text-xs text-gray-400 block">GS #{{ $log->gs_id }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-700 border border-gray-200">
                                {{ $log->by }}
                            </span>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            @if ($log->code === '1')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                    Đã kick
                                </span>
                            @elseif ($log->code === '0')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                                    Đang xử lý
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-800 border border-rose-200">
                                    Không thành công
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-gray-600 whitespace-nowrap">
                            {{ $log->result ?? '—' }}
                        </td>
                        <td class="px-4 py-3 text-gray-700 max-w-xs truncate" title="{{ $log->msg }}">
                            {{ $log->msg ?: '—' }}
                            @if ($log->note)
                                <span class="text-xs text-gray-400 block truncate">Ghi chú: {{ $log->note }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-500 text-xs max-w-[140px] truncate" title="{{ $log->reason }}">
                            {{ $log->reason ?: '—' }}
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <a href="{{ route('admin.game-kicks.show', $log) }}" class="btn-xs btn-xs-primary">
                                Chi tiết
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="px-4 py-10 text-center text-gray-400">
                            Chưa có dữ liệu log kick tài khoản nào phù hợp điều kiện lọc.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $logs->links() }}</div>

</x-admin-layout>
