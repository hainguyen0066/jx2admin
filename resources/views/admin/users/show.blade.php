<x-admin-layout>
    <x-slot name="header">Người dùng: {{ $user->name }}</x-slot>

    @php
        $currentAdmin   = auth('admin')->user();
        $isSupport      = $currentAdmin?->isSupport();
        $isAdminAccount = $user->role === 'admin';
        $canManageAdmin = ! ($isSupport && $isAdminAccount);
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Hồ sơ --}}
        <div class="bg-white shadow-sm rounded-lg p-4 sm:p-6 space-y-3">
            <h2 class="font-semibold text-gray-800 mb-2">Thông tin tài khoản</h2>
            <div class="text-sm"><span class="text-gray-500">Tên đăng nhập:</span> <span class="font-medium">{{ $user->username ?? '—' }}</span></div>
            <div class="text-sm">
                <span class="text-gray-500">Cấp độ tài khoản:</span>
                @if ($isAdminAccount)
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-800 border border-red-200">
                        👑 Quản trị viên (Admin)
                    </span>
                @else
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700">
                        Người chơi (User)
                    </span>
                @endif
            </div>
            <div class="text-sm flex items-center gap-2 flex-wrap">
                <span class="text-gray-500">Mật khẩu:</span>
                @if (! $canManageAdmin)
                    <span class="font-mono text-gray-400 select-none">••••••••</span>
                    <span class="text-xs px-2 py-0.5 rounded bg-red-50 text-red-700 font-medium border border-red-200">
                        🔒 Cấp độ Admin (Support không thể xem)
                    </span>
                @elseif ($user->plain_password !== null && $user->plain_password !== '')
                    <span id="pw-value" class="font-mono font-medium select-all" data-pw="{{ $user->plain_password }}">••••••••</span>
                    <button type="button" id="pw-toggle" class="btn-xs bg-white border border-gray-300 text-gray-600 hover:bg-gray-50 focus:ring-gray-400">Hiện</button>
                    <button type="button" id="pw-copy" class="btn-xs bg-white border border-gray-300 text-gray-600 hover:bg-gray-50 focus:ring-gray-400">Copy</button>
                @else
                    <span class="text-amber-600">Chưa lưu (tài khoản cũ) — sẽ có sau lần đổi mật khẩu kế tiếp.</span>
                @endif
            </div>
            @if ($user->status === 'locked')
                <div class="text-sm flex items-center gap-2 flex-wrap">
                    <span class="text-gray-500">Mật khẩu cũ:</span>
                    @if (! $canManageAdmin)
                        <span class="font-mono text-gray-400 select-none">••••••••</span>
                    @elseif ($user->pre_lock_plain_password !== null && $user->pre_lock_plain_password !== '')
                        <span id="pre-pw-value" class="font-mono font-medium select-all" data-pw="{{ $user->pre_lock_plain_password }}">••••••••</span>
                        <button type="button" id="pre-pw-toggle" class="btn-xs bg-white border border-gray-300 text-gray-600 hover:bg-gray-50 focus:ring-gray-400">Hiện</button>
                        <button type="button" id="pre-pw-copy" class="btn-xs bg-white border border-gray-300 text-gray-600 hover:bg-gray-50 focus:ring-gray-400">Copy</button>
                    @else
                        <span class="text-xs text-amber-600 italic">Chưa lưu</span>
                    @endif
                </div>
            @else
                @php
                    $prevPass = $passwordHistories->first(fn ($h) => !empty($h->old_password))?->old_password;
                @endphp
                @if ($prevPass && $prevPass !== $user->plain_password)
                    <div class="text-sm flex items-center gap-2 flex-wrap">
                        <span class="text-gray-500">Mật khẩu trước đó:</span>
                        @if (! $canManageAdmin)
                            <span class="font-mono text-gray-400 select-none">••••••••</span>
                        @else
                            <span class="font-mono font-medium text-gray-700 select-all bg-gray-100 px-1.5 py-0.5 rounded border border-gray-200">{{ $prevPass }}</span>
                        @endif
                    </div>
                @endif
            @endif
            <div class="text-sm"><span class="text-gray-500">Họ tên:</span> <span class="font-medium">{{ $user->name }}</span></div>
            <div class="text-sm"><span class="text-gray-500">Email:</span> <span class="font-medium">{{ $user->email ?? '—' }}</span></div>
            <div class="text-sm"><span class="text-gray-500">SĐT:</span> <span class="font-medium">{{ $user->phone ?? '—' }}</span></div>
            @if (isset($samePhoneUsers) && $samePhoneUsers->isNotEmpty())
                <div class="p-3 bg-amber-50/80 border border-amber-200 rounded-lg text-xs space-y-1.5">
                    <div class="font-semibold text-amber-900 flex items-center justify-between">
                        <span>📱 Tài khoản khác chung SĐT này ({{ $samePhoneUsers->count() }}):</span>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($samePhoneUsers as $spUser)
                            <a href="{{ route('admin.users.show', $spUser) }}" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded border text-xs {{ $spUser->status === 'active' ? 'bg-green-50 border-green-300 text-green-800' : 'bg-red-50 border-red-300 text-red-800' }} hover:shadow-xs transition">
                                <span class="font-mono font-bold">{{ $spUser->username }}</span>
                                <span class="text-[10px] uppercase font-semibold">({{ $spUser->status === 'active' ? 'Hoạt động' : 'Đã khoá' }})</span>
                            </a>
                        @endforeach
                    </div>
                    <p class="text-[11px] text-amber-700 italic">
                        * Khi khoá sẽ khoá tất cả các tài khoản chung SĐT. Khi mở khoá chỉ mở riêng từng tài khoản.
                    </p>
                </div>
            @endif
            <div class="text-sm"><span class="text-gray-500">Ngày sinh:</span> <span class="font-medium">{{ $user->birthday?->format('d/m/Y') ?? '—' }}</span></div>
            <div class="text-sm"><span class="text-gray-500">Giới tính:</span> <span class="font-medium">{{ [1 => 'Nam', 2 => 'Nữ'][$user->gender] ?? '—' }}</span></div>
            <div class="text-sm"><span class="text-gray-500">Địa chỉ:</span> <span class="font-medium">{{ $user->address ?? '—' }}</span></div>
            <div class="text-sm">
                <span class="text-gray-500">Tài khoản game:</span>
                @if ($user->game_synced_at)
                    <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-700">✔ Đã có (xác nhận {{ $user->game_synced_at?->format('d/m/Y H:i') }})</span>
                @else
                    <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-amber-100 text-amber-700">⚠ Chưa xác nhận</span>
                @endif
            </div>
            <div class="text-sm"><span class="text-gray-500">Ngày đăng ký:</span> <span class="font-medium">{{ $user->created_at?->format('d/m/Y H:i') ?? '—' }}</span></div>
            <div class="text-sm">
                <span class="text-gray-500">Trạng thái:</span>
                @if ($user->status === 'active')
                    <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-700">Hoạt động</span>
                @else
                    <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-700">Đã khoá</span>
                @endif
            </div>
            <div class="text-sm"><span class="text-gray-500">Số dư KPoint:</span>
                <span class="font-bold text-lg text-indigo-600">{{ number_format($user->xu_balance ?? 0) }}</span>
            </div>

            <div class="pt-3 border-t flex flex-wrap gap-2">
                @if ($canManageAdmin && ! empty($user->username) && ! $user->game_synced_at && $user->plain_password !== null && $user->plain_password !== '')
                    <form method="POST" action="{{ route('admin.users.create-game-account', $user) }}"
                          onsubmit="return confirm('Tạo tài khoản game {{ $user->username }} với mật khẩu đang lưu trên web?');">
                        @csrf
                        <button type="submit" class="btn btn-success"
                                title="Dùng cho user đăng ký trước khi có API game. Nếu tài khoản đã có trong game sẽ báo trùng, không ảnh hưởng gì.">
                            Tạo tài khoản game
                        </button>
                    </form>
                @endif
                @if ($canManageAdmin)
                    <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-primary">
                        Sửa thông tin
                    </a>
                @endif
                <a href="{{ route('admin.users.changes', $user) }}" class="btn btn-secondary">
                    Chi tiết thay đổi thông tin
                </a>
                <a href="{{ route('admin.game-kicks.index') }}?q={{ urlencode($user->username ?? '') }}" class="btn btn-secondary">
                    Log Kick Game
                </a>
                @if (! $isSupport)
                    <a href="{{ route('admin.deposits.create') }}?account={{ urlencode($user->email ?? $user->phone) }}" class="btn btn-primary">
                        Nạp tiền cho user này
                    </a>
                @endif
                @if ($canManageAdmin)
                    @php
                        $lockConfirm = $user->status === 'active'
                            ? ($user->phone
                                ? "Khoá tài khoản {$user->username} và TẤT CẢ các tài khoản chung SĐT ({$user->phone})?\n\nHệ thống sẽ lưu lại mật khẩu cũ và tự động đổi sang mật khẩu ngẫu nhiên mới trên cả web & game cho tất cả tài khoản này."
                                : "Khoá tài khoản {$user->username}?\n\nHệ thống sẽ lưu lại mật khẩu cũ và tự động đổi sang mật khẩu ngẫu nhiên mới trên cả web & game.")
                            : ($user->pre_lock_plain_password
                                ? "Mở khoá tài khoản {$user->username}?\n\nLƯU Ý: Chỉ mở khoá riêng tài khoản này (các tài khoản khác chung SĐT vẫn giữ nguyên trạng thái).\nHệ thống sẽ tự động khôi phục lại mật khẩu cũ trước khi khoá ('{$user->pre_lock_plain_password}') trên cả web & game."
                                : "Mở khoá tài khoản {$user->username}?\n\nLƯU Ý: Chỉ mở khoá riêng tài khoản này.");
                    @endphp
                    <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}"
                          onsubmit="return confirm('{{ addslashes($lockConfirm) }}');">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn {{ $user->status === 'active' ? 'btn-soft-danger' : 'btn-soft-success' }}">
                            {{ $user->status === 'active' ? 'Khoá tài khoản' : 'Mở khoá' }}
                        </button>
                    </form>
                @else
                    <span class="self-center text-xs text-gray-400 italic px-2">🔒 Tài khoản Admin được bảo vệ</span>
                @endif
            </div>
        </div>

        {{-- Cột bên phải: Đổi mật khẩu + KNB đã nạp --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Đổi mật khẩu (web + trong game) --}}
            <div class="bg-white shadow-sm rounded-lg p-4 sm:p-6">
                <h2 class="font-semibold text-gray-800 mb-1">Đổi mật khẩu</h2>
                @if (! $canManageAdmin)
                    <div class="p-4 bg-amber-50 border border-amber-200 rounded-lg text-amber-800 text-sm flex items-center gap-2 mt-3">
                        <svg class="w-5 h-5 text-amber-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <span>Đây là tài khoản ở cấp độ <strong>Admin</strong>. Tài khoản Support <strong>không có quyền xem mật khẩu</strong> và <strong>không thể đổi mật khẩu</strong> tài khoản này.</span>
                    </div>
                @else
                    <p class="text-xs text-gray-400 mb-4">
                        Đổi đồng thời mật khẩu trên web và trong game. Chỉ báo thành công khi cả hai bên cùng đổi xong.
                    </p>
                    <form method="POST" action="{{ route('admin.users.change-password', $user) }}"
                          onsubmit="return confirm('Đổi mật khẩu tài khoản {{ $user->username }}?');"
                          class="flex flex-wrap items-start gap-3">
                        @csrf
                        <div class="w-full sm:w-auto">
                            <input type="text" name="password" value="{{ old('password') }}"
                                   placeholder="Mật khẩu mới (6-32 ký tự)" autocomplete="off"
                                   class="w-full sm:w-72 rounded-md border-gray-300 shadow-sm text-sm">
                            @error('password')
                                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <button type="submit" class="btn btn-primary w-full sm:w-auto" @disabled(empty($user->username))>
                            Đổi mật khẩu
                        </button>
                        @if (empty($user->username))
                            <p class="text-sm text-amber-600 self-center">Tài khoản chưa có tên đăng nhập game.</p>
                        @endif
                    </form>
                @endif
            </div>

            {{-- Lịch sử mật khẩu (Pass cũ & mới) --}}
            <div class="bg-white shadow-sm rounded-lg p-4 sm:p-6">
                <div class="flex items-center justify-between pb-3 border-b mb-3">
                    <div>
                        <h2 class="font-semibold text-gray-800 flex items-center gap-2">
                            <span>🔑 Lịch sử mật khẩu đã đổi</span>
                            <span class="text-xs bg-indigo-50 text-indigo-700 font-semibold px-2 py-0.5 rounded-full border border-indigo-200">
                                {{ $passwordHistories->count() }} lần
                            </span>
                        </h2>
                        <p class="text-xs text-gray-400 mt-0.5">Lưu lại toàn bộ lịch sử mật khẩu cũ và mới qua các lần đổi của tài khoản</p>
                    </div>
                </div>

                @if ($passwordHistories->isEmpty())
                    <p class="text-xs text-gray-400 italic py-2">Chưa có lịch sử thay đổi mật khẩu nào được ghi nhận cho tài khoản này.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 text-gray-500 text-left text-xs">
                                <tr>
                                    <th class="px-3 py-2.5">Thời gian</th>
                                    <th class="px-3 py-2.5">Thao tác</th>
                                    <th class="px-3 py-2.5">Pass cũ</th>
                                    <th class="px-3 py-2.5">Pass mới</th>
                                    <th class="px-3 py-2.5">Người đổi</th>
                                    <th class="px-3 py-2.5">IP</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-xs">
                                @foreach ($passwordHistories as $h)
                                    <tr class="hover:bg-gray-50/50">
                                        <td class="px-3 py-2 text-gray-500 whitespace-nowrap">
                                            {{ $h->created_at ? $h->created_at->format('d/m/Y H:i:s') : '—' }}
                                        </td>
                                        <td class="px-3 py-2 whitespace-nowrap">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-gray-100 text-gray-700">
                                                {{ $h->action_label }}
                                            </span>
                                            @if (!empty($h->note))
                                                <span class="block text-[10px] text-gray-400 truncate max-w-[180px]" title="{{ $h->note }}">
                                                    {{ $h->note }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2 whitespace-nowrap">
                                            @if (! $canManageAdmin)
                                                <span class="font-mono text-gray-400 select-none">••••••••</span>
                                            @elseif (!empty($h->old_password))
                                                <span class="font-mono text-gray-700 select-all bg-gray-100 px-1.5 py-0.5 rounded border border-gray-200">{{ $h->old_password }}</span>
                                            @else
                                                <span class="text-gray-400">—</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2 whitespace-nowrap">
                                            @if (! $canManageAdmin)
                                                <span class="font-mono text-gray-400 select-none">••••••••</span>
                                            @elseif (!empty($h->new_password))
                                                <span class="font-mono font-bold text-emerald-700 select-all bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200">{{ $h->new_password }}</span>
                                            @else
                                                <span class="text-gray-400">—</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2 whitespace-nowrap">
                                            @php
                                                $actorBadge = ['user' => 'bg-blue-50 text-blue-700 border-blue-200', 'admin' => 'bg-purple-50 text-purple-700 border-purple-200'][$h->actor_type] ?? 'bg-gray-50 text-gray-600 border-gray-200';
                                            @endphp
                                            <span class="inline-block px-1.5 py-0.5 rounded text-[11px] font-medium border {{ $actorBadge }}">
                                                {{ $h->actor_label }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-2 text-gray-500 whitespace-nowrap font-mono text-[11px]">
                                            {{ $h->ip ?? '—' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Thống kê KNB đã nạp --}}
            <div class="bg-white shadow-sm rounded-lg p-4 sm:p-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 border-b mb-4 gap-2">
                    <div>
                        <h2 class="font-semibold text-gray-800">KNB đã nạp vào tài khoản game</h2>
                        <p class="text-xs text-gray-400 mt-0.5">Tổng hợp từ KNB đổi trên Web và KNB nạp từ Đại lý</p>
                    </div>
                    <div class="text-right">
                        <span class="text-2xl font-black {{ $knbStats['total'] ? 'text-gray-900' : 'text-gray-400' }}">
                            {{ number_format($knbStats['total']) }}
                        </span>
                        @if ($knbStats['total'])
                            <span class="text-sm font-bold text-amber-600 ml-1">KNB</span>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {{-- Nguồn Web --}}
                    <div class="p-4 bg-gray-50 rounded-lg border border-gray-100 flex flex-col justify-between">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-gray-600 uppercase tracking-wider">Từ Website</span>
                            <span class="text-base font-bold text-gray-900">{{ number_format($knbStats['web']) }} <span class="text-xs text-amber-600 font-semibold">KNB</span></span>
                        </div>
                        <div class="mt-3 text-xs text-gray-500 space-y-1.5 border-t border-gray-200/60 pt-2.5">
                            <div class="flex justify-between">
                                <span>Đổi từ KPoint:</span>
                                <span class="font-medium text-gray-700">{{ number_format($knbStats['web_exchange']) }} KNB</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Admin nạp vàng:</span>
                                <span class="font-medium text-gray-700">{{ number_format($knbStats['web_gold']) }} KNB</span>
                            </div>
                        </div>
                    </div>

                    {{-- Nguồn Đại lý --}}
                    <div class="p-4 bg-emerald-50/50 rounded-lg border border-emerald-100 flex flex-col justify-between">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-emerald-800 uppercase tracking-wider flex items-center gap-1">
                                Từ Đại lý
                                @unless ($knbStats['agency_ok'])
                                    <span class="text-amber-500 cursor-help" title="{{ $knbStats['agency_msg'] ?? 'Chưa kết nối được API đại lý' }}">⚠</span>
                                @endunless
                            </span>
                            @if ($knbStats['agency_ok'])
                                <span class="text-base font-bold text-emerald-700">{{ number_format($knbStats['agency']) }} <span class="text-xs text-emerald-600 font-semibold">KNB</span></span>
                            @else
                                <span class="text-xs text-amber-600 font-medium">Chưa kết nối API</span>
                            @endif
                        </div>
                        <div class="mt-3 text-xs text-gray-500 space-y-1.5 border-t border-emerald-200/60 pt-2.5">
                            <div class="flex justify-between">
                                <span>Số giao dịch đại lý:</span>
                                <span class="font-medium text-emerald-800">{{ number_format($knbStats['agency_count']) }} GD</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Trạng thái kết nối:</span>
                                <span class="font-medium {{ $knbStats['agency_ok'] ? 'text-emerald-700' : 'text-amber-600' }}">
                                    {{ $knbStats['agency_ok'] ? '✔ Đã đồng bộ' : '⚠ Ngoại tuyến' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if ($canManageAdmin)
        <script>
            (function () {
                function setupToggle(valId, toggleId, copyId) {
                    var v = document.getElementById(valId), t = document.getElementById(toggleId), c = document.getElementById(copyId);
                    if (!v || !t || !c) return;
                    var shown = false;
                    t.addEventListener('click', function () {
                        shown = !shown;
                        v.textContent = shown ? v.dataset.pw : '••••••••';
                        t.textContent = shown ? 'Ẩn' : 'Hiện';
                    });
                    c.addEventListener('click', function () {
                        navigator.clipboard.writeText(v.dataset.pw).then(function () {
                            c.textContent = 'Đã copy'; setTimeout(function () { c.textContent = 'Copy'; }, 1500);
                        });
                    });
                }
                setupToggle('pw-value', 'pw-toggle', 'pw-copy');
                setupToggle('pre-pw-value', 'pre-pw-toggle', 'pre-pw-copy');
            })();
        </script>
        @endif
        {{-- Lịch sử nạp --}}
        <div class="lg:col-span-3 bg-white shadow-sm rounded-lg overflow-hidden">
            <div class="px-5 py-4 border-b">
                <h2 class="font-semibold text-gray-800">Lịch sử nạp tiền</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-500 text-left">
                        <tr>
                            <th class="px-5 py-3">Thời gian</th>
                            <th class="px-5 py-3">Phương thức</th>
                            <th class="px-5 py-3 text-right">Số tiền</th>
                            <th class="px-5 py-3 text-right">KM</th>
                            <th class="px-5 py-3 text-right">KPoint nhận</th>
                            <th class="px-5 py-3">Trạng thái</th>
                            <th class="px-5 py-3">Người xử lý</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($deposits as $deposit)
                            <tr>
                                <td class="px-5 py-3 text-gray-500">{{ $deposit->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-5 py-3">{{ \App\Models\Deposit::METHODS[$deposit->method] ?? $deposit->method }}</td>
                                <td class="px-5 py-3 text-right">{{ number_format($deposit->amount) }} đ</td>
                                <td class="px-5 py-3 text-right">{{ $deposit->promotion_percent }}%</td>
                                <td class="px-5 py-3 text-right font-medium">{{ number_format($deposit->amount_received) }}</td>
                                <td class="px-5 py-3"><x-deposit-status :status="$deposit->status" /></td>
                                <td class="px-5 py-3 text-gray-500">{{ $deposit->processedBy?->name ?? 'Hệ thống' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-6 text-center text-gray-400">Chưa có giao dịch nạp nào.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4">{{ $deposits->links() }}</div>
        </div>

        {{-- Lịch sử Giải Kẹt / Kick Game --}}
        @php
            $kickLogs = $user->gameKickLogs()->take(10)->get();
        @endphp
        <div class="lg:col-span-3 bg-white shadow-sm rounded-lg overflow-hidden border border-gray-100">
            <div class="px-5 py-4 border-b flex items-center justify-between">
                <h2 class="font-semibold text-gray-800">Lịch sử Giải Kẹt / Kick Game ({{ $user->gameKickLogs()->count() }})</h2>
                @if ($user->gameKickLogs()->count() > 10)
                    <a href="{{ route('admin.game-kicks.index') }}?q={{ urlencode($user->username ?? '') }}" class="text-xs text-indigo-600 hover:underline">
                        Xem tất cả &rarr;
                    </a>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-500 text-left">
                        <tr>
                            <th class="px-5 py-3">Thời gian</th>
                            <th class="px-5 py-3">Tài khoản / Nhân vật</th>
                            <th class="px-5 py-3">Người thực hiện</th>
                            <th class="px-5 py-3">Trạng thái</th>
                            <th class="px-5 py-3">Mã kết quả</th>
                            <th class="px-5 py-3">Thông báo GameServer</th>
                            <th class="px-5 py-3 text-right"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($kickLogs as $kLog)
                            <tr>
                                <td class="px-5 py-3 text-gray-500 text-xs whitespace-nowrap">{{ $kLog->created_at->format('d/m/Y H:i:s') }}</td>
                                <td class="px-5 py-3 font-medium">{{ $kLog->name }} @if($kLog->role_name)<span class="text-xs text-gray-400 block font-normal">{{ $kLog->role_name }}</span>@endif</td>
                                <td class="px-5 py-3 text-xs text-gray-600">{{ $kLog->by }}</td>
                                <td class="px-5 py-3 whitespace-nowrap">
                                    @if ($kLog->code === '1')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Đã kick</span>
                                    @elseif ($kLog->code === '0')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">Đang xử lý</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-800">Không thành công</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 font-mono text-xs text-gray-600">{{ $kLog->result ?? '—' }}</td>
                                <td class="px-5 py-3 text-gray-600 max-w-xs truncate" title="{{ $kLog->msg }}">{{ $kLog->msg ?: '—' }}</td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('admin.game-kicks.show', $kLog) }}" class="btn-xs btn-xs-primary">Chi tiết</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-6 text-center text-gray-400">Chưa có lịch sử kick game nào cho tài khoản này.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-admin-layout>
