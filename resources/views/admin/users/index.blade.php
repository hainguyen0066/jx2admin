<x-admin-layout>
    <x-slot name="header">Người dùng</x-slot>


    <div class="mb-4">
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary w-full sm:w-auto text-center inline-block">
            + Tạo tài khoản
        </a>
    </div>

    {{-- Bước 2: hỏi checkuser.php cho user chưa đánh dấu (theo bộ lọc q/status đang xem), chỉ đánh dấu, không tạo/đổi gì --}}
    @php $pending = $gameStats['none']; $synced = $gameStats['total'] - $gameStats['none']; @endphp
    <div class="mb-5 rounded-lg border-2 p-4 md:p-5 flex flex-col sm:flex-row sm:items-center gap-4 shadow-sm
                {{ $pending > 0 ? 'bg-amber-50 border-amber-400' : 'bg-emerald-50 border-emerald-300' }}">
        <div class="flex-shrink-0 w-12 h-12 rounded-full flex items-center justify-center
                    {{ $pending > 0 ? 'bg-amber-100 text-amber-600' : 'bg-emerald-100 text-emerald-600' }}">
            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                @if ($pending > 0)
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
                @else
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                @endif
            </svg>
        </div>

        <div class="flex-1 min-w-0">
            <h2 class="font-bold text-base {{ $pending > 0 ? 'text-amber-800' : 'text-emerald-800' }}">
                Kiểm tra tài khoản Ingame
            </h2>
            <p class="text-sm mt-0.5 {{ $pending > 0 ? 'text-amber-700' : 'text-emerald-700' }}">
                @if ($pending > 0)
                    Còn <strong class="text-lg">{{ number_format($pending) }}</strong> / {{ number_format($gameStats['total']) }} user
                    <strong>chưa xác nhận</strong> có tài khoản trong game.
                @else
                    Tất cả {{ number_format($gameStats['total']) }} user đã được xác nhận có tài khoản trong game.
                @endif
            </p>
            <p class="text-xs text-gray-500 mt-1">
                Hỏi máy chủ game (<code>checkuser.php</code>) cho tối đa 50 user chưa đánh dấu mỗi lần bấm, theo bộ lọc tìm kiếm/trạng thái đang xem.
                Chỉ <strong>đánh dấu</strong> user đã có tài khoản — không tạo tài khoản, không đổi mật khẩu.
            </p>
            <div class="text-xs mt-1.5 flex flex-wrap gap-3">
                <a href="{{ route('admin.users.index', ['game' => 'none']) }}" class="text-amber-700 hover:underline font-medium">⚠ Xem {{ number_format($pending) }} user chưa xác nhận</a>
                <a href="{{ route('admin.users.index', ['game' => 'ok']) }}" class="text-emerald-700 hover:underline font-medium">✔ Xem {{ number_format($synced) }} user đã có</a>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.users.check-game') }}" class="w-full sm:w-auto flex-shrink-0"
              onsubmit="return confirm('Kiểm tra tài khoản game cho tối đa 50 user chưa đánh dấu (theo bộ lọc hiện tại)?');">
            @csrf
            <input type="hidden" name="q" value="{{ request('q') }}">
            <input type="hidden" name="status" value="{{ request('status') }}">
            <button type="submit"
                    class="btn text-base w-full sm:w-auto
                           {{ $pending > 0
                               ? 'bg-emerald-600 hover:bg-emerald-700 text-white ring-2 ring-emerald-300 ring-offset-2 ring-offset-amber-50 animate-pulse hover:animate-none focus:ring-emerald-500'
                               : 'bg-gray-200 text-gray-500 cursor-not-allowed shadow-none' }}"
                    @disabled($pending === 0)
                    title="Chỉ kiểm tra và đánh dấu user đã có tài khoản trong game. Không tạo tài khoản, không đổi mật khẩu.">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Check khoản Ingame
                @if ($pending > 0)
                    <span class="ml-1 px-2 py-0.5 rounded-full bg-white/25 text-sm">{{ number_format($pending) }}</span>
                @endif
            </button>
        </form>
    </div>

    <form method="GET" action="{{ route('admin.users.index') }}" class="mb-4 flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Tìm username / tên / email / SĐT..."
               class="rounded-md border-gray-300 shadow-sm text-sm w-full sm:w-64">
        <select name="status" class="rounded-md border-gray-300 shadow-sm text-sm w-full sm:w-auto">
            <option value="">Tất cả trạng thái</option>
            <option value="active" @selected(request('status') === 'active')>Hoạt động</option>
            <option value="locked" @selected(request('status') === 'locked')>Đã khoá</option>
        </select>
        <select name="game" class="rounded-md border-gray-300 shadow-sm text-sm w-full sm:w-auto">
            <option value="">TK game: tất cả</option>
            <option value="none" @selected(request('game') === 'none')>⚠ Chưa có TK game</option>
            <option value="ok" @selected(request('game') === 'ok')>✔ Đã có TK game</option>
        </select>
        <button type="submit" class="btn btn-dark w-full sm:w-auto">Lọc</button>
    </form>

    @php
        $isCurrentSupport = auth('admin')->user()?->isSupport();
        $initialPasswords = [];
        foreach ($users as $u) {
            $initialPasswords[$u->id] = $u->plain_password ?? '';
        }
    @endphp

    <script>
        window.userTableConfig = {
            csrfToken: '{{ csrf_token() }}',
            passwords: @json($initialPasswords),
            changePasswordUrlTemplate: '{{ route('admin.users.change-password', '__ID__') }}',
        };

        window.userTableManager = function(config) {
            config = config || window.userTableConfig || {};
            return {
                csrfToken: config.csrfToken,
                userPasswords: config.passwords || {},
                changePasswordUrlTemplate: config.changePasswordUrlTemplate,

                modalOpen: false,
                isSubmitting: false,
                modalUser: { id: null, username: '', name: '' },
                modalPassword: '',
                modalError: '',
                showNewPw: false,

                toast: {
                    show: false,
                    message: '',
                    type: 'success',
                    timer: null,
                },

                showToast(message, type = 'success') {
                    if (this.toast.timer) clearTimeout(this.toast.timer);
                    this.toast.message = message;
                    this.toast.type = type;
                    this.toast.show = true;
                    this.toast.timer = setTimeout(() => {
                        this.toast.show = false;
                    }, 3500);
                },

                generateRandomPassword() {
                    const chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
                    let res = '';
                    for (let i = 0; i < 8; i++) {
                        res += chars.charAt(Math.floor(Math.random() * chars.length));
                    }
                    this.modalPassword = res;
                    this.showNewPw = true;
                },

                openChangePasswordModal(id, username, name) {
                    this.modalUser = { id: id, username: username, name: name };
                    this.modalPassword = '';
                    this.modalError = '';
                    this.showNewPw = false;
                    this.isSubmitting = false;
                    this.modalOpen = true;
                },

                closeModal() {
                    if (this.isSubmitting) return;
                    this.modalOpen = false;
                },

                async submitChangePassword() {
                    if (!this.modalPassword || this.modalPassword.trim().length < 6) {
                        this.modalError = 'Mật khẩu phải có từ 6 đến 32 ký tự.';
                        return;
                    }

                    this.isSubmitting = true;
                    this.modalError = '';

                    try {
                        const url = this.changePasswordUrlTemplate.replace('__ID__', this.modalUser.id);
                        const response = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                            body: JSON.stringify({ password: this.modalPassword }),
                        });

                        const data = await response.json();

                        if (!response.ok || !data.success) {
                            this.modalError = data.message || 'Đổi mật khẩu thất bại. Vui lòng thử lại.';
                            return;
                        }

                        // Cập nhật ngay trên bảng giao diện
                        this.userPasswords[this.modalUser.id] = this.modalPassword;
                        this.modalOpen = false;
                        this.showToast(data.message || `Đã đổi mật khẩu tài khoản ${this.modalUser.username} thành công!`);
                    } catch (err) {
                        this.modalError = 'Lỗi kết nối tới máy chủ. Vui lòng kiểm tra lại mạng.';
                    } finally {
                        this.isSubmitting = false;
                    }
                },
            };
        };

        if (window.Alpine) {
            window.Alpine.data('userTableManager', window.userTableManager);
        } else {
            document.addEventListener('alpine:init', () => {
                window.Alpine.data('userTableManager', window.userTableManager);
            });
        }
    </script>

    <div x-data="userTableManager(window.userTableConfig)" class="relative">

        {{-- Toast notification --}}
        <div x-show="toast.show"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-2"
             class="fixed top-6 right-6 z-50 flex items-center gap-2 px-4 py-3 rounded-lg shadow-lg text-sm font-medium border"
             :class="toast.type === 'error' ? 'bg-red-50 text-red-800 border-red-300' : 'bg-emerald-50 text-emerald-800 border-emerald-300'"
             style="display: none;">
            <svg x-show="toast.type !== 'error'" class="w-5 h-5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            <svg x-show="toast.type === 'error'" class="w-5 h-5 text-red-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <span x-text="toast.message"></span>
        </div>

        <div class="bg-white shadow-sm rounded-lg overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-500 text-left">
                    <tr>
                        <th class="px-5 py-3">ID</th>
                        <th class="px-5 py-3">Tên</th>
                        <th class="px-5 py-3">Username</th>
                        <th class="px-5 py-3">Mật khẩu</th>
                        <th class="px-5 py-3">SĐT</th>
                        <th class="px-5 py-3 text-right">Số dư KPoint</th>
                        <th class="px-5 py-3 text-right whitespace-nowrap">
                            <span title="KNB đổi từ web (Point đổi KNB) + nạp vàng admin + KNB đại lý đã nạp vào TK game">KNB đã nạp</span>
                            @unless ($agencyKpoint['ok'])
                                <span class="text-amber-500 cursor-help" title="Chưa lấy được số của đại lý: {{ $agencyKpoint['message'] }} — cột đang chỉ tính phần nạp trên web.">⚠</span>
                            @endunless
                        </th>
                        <th class="px-5 py-3">Ngày đăng ký</th>
                        <th class="px-5 py-3">TK game</th>
                        <th class="px-5 py-3">Trạng thái</th>
                        <th class="px-5 py-3 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse ($users as $user)
                        @php $isAdminUser = $user->role === 'admin'; @endphp
                        <tr class="{{ $isAdminUser ? 'bg-red-50/25 hover:bg-red-50/50' : 'hover:bg-gray-50' }} transition-colors">
                            <td class="px-5 py-3 text-gray-500">{{ $user->id }}</td>
                            <td class="px-5 py-3 font-medium text-gray-800">{{ $user->name }}</td>
                            <td class="px-5 py-3 font-medium text-gray-800">
                                <div class="flex items-center gap-1.5">
                                    <span>{{ $user->username }}</span>
                                    @if ($isAdminUser)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-red-100 text-red-800 border border-red-200" title="Tài khoản cấp Admin">
                                            👑 Admin
                                        </span>
                                    @endif
                                </div>
                            </td>

                            {{-- Cột Mật khẩu: •••••••• [Hiện] [Sửa] --}}
                            <td class="px-5 py-3 whitespace-nowrap">
                                @if ($isAdminUser && $isCurrentSupport)
                                    <span class="font-mono text-xs text-gray-400 select-none">••••••••</span>
                                    <span class="text-[11px] text-gray-400 italic ml-1" title="Support không thể xem mật khẩu Admin">🔒</span>
                                @elseif (!empty($user->plain_password))
                                    <div class="inline-flex items-center gap-1.5" x-data="{ revealed: false }">
                                        <span class="font-mono font-medium text-xs select-all min-w-[64px]"
                                              x-text="revealed ? (userPasswords[{{ $user->id }}] || '{{ addslashes($user->plain_password) }}') : '••••••••'">
                                            ••••••••
                                        </span>
                                        <button type="button"
                                                @click="revealed = !revealed"
                                                class="btn-xs bg-white border border-gray-300 text-gray-600 hover:bg-gray-50 focus:ring-gray-400 cursor-pointer"
                                                x-text="revealed ? 'Ẩn' : 'Hiện'">
                                            Hiện
                                        </button>
                                        <button type="button"
                                                @click="openChangePasswordModal({{ $user->id }}, '{{ addslashes($user->username ?? '') }}', '{{ addslashes($user->name) }}')"
                                                class="btn-xs bg-indigo-50 border border-indigo-200 text-indigo-700 hover:bg-indigo-100 flex items-center gap-1 cursor-pointer"
                                                title="Đổi mật khẩu nhanh">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                            </svg>
                                            <span>Sửa</span>
                                        </button>
                                    </div>
                                @else
                                    <div class="inline-flex items-center gap-1.5" x-data="{ revealed: false }">
                                        <template x-if="userPasswords[{{ $user->id }}]">
                                            <div class="inline-flex items-center gap-1.5">
                                                <span class="font-mono font-medium text-xs select-all min-w-[64px]"
                                                      x-text="revealed ? userPasswords[{{ $user->id }}] : '••••••••'">
                                                    ••••••••
                                                </span>
                                                <button type="button"
                                                        @click="revealed = !revealed"
                                                        class="btn-xs bg-white border border-gray-300 text-gray-600 hover:bg-gray-50 focus:ring-gray-400 cursor-pointer"
                                                        x-text="revealed ? 'Ẩn' : 'Hiện'">
                                                    Hiện
                                                </button>
                                            </div>
                                        </template>
                                        <template x-if="!userPasswords[{{ $user->id }}]">
                                            <span class="text-xs text-amber-600 italic">Chưa lưu</span>
                                        </template>
                                        @if (! ($isCurrentSupport && $isAdminUser))
                                            <button type="button"
                                                    @click="openChangePasswordModal({{ $user->id }}, '{{ addslashes($user->username ?? '') }}', '{{ addslashes($user->name) }}')"
                                                    class="btn-xs bg-indigo-50 border border-indigo-200 text-indigo-700 hover:bg-indigo-100 flex items-center gap-1 cursor-pointer"
                                                    title="Đặt mật khẩu">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                                </svg>
                                                <span>Sửa</span>
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            </td>

                            <td class="px-5 py-3 text-gray-500">{{ $user->phone ?? '—' }}</td>
                            <td class="px-5 py-3 text-right font-medium">{{ number_format($user->xu_balance ?? 0) }}</td>
                            @php
                                $webKnb = (int) $user->web_exchanged_knb + (int) $user->web_direct_gold;
                                $agencyRow = $agencyKpoint['data'][mb_strtolower((string) $user->username)] ?? null;
                                $agencyKnb = (int) ($agencyRow['knb_amount'] ?? 0);
                                $totalKnb = $webKnb + $agencyKnb;
                            @endphp
                            <td class="px-5 py-3 text-right whitespace-nowrap"
                                title="Web: {{ number_format($webKnb) }} KNB{{ $agencyKpoint['ok'] ? ' · Đại lý: ' . number_format($agencyKnb) . ' KNB (' . ($agencyRow['count'] ?? 0) . ' GD)' : ' · Đại lý: chưa lấy được' }}">
                                <span class="font-bold {{ $totalKnb ? 'text-gray-900' : 'text-gray-400' }}">{{ number_format($totalKnb) }}</span>
                                @if ($totalKnb)
                                    <span class="text-[11px] font-semibold text-amber-600">KNB</span>
                                @endif
                                @if ($agencyKnb)
                                    <span class="block text-xs text-emerald-600 font-medium">đại lý {{ number_format($agencyKnb) }} KNB</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-gray-500">{{ $user->created_at->format('d/m/Y') }}</td>
                            <td class="px-5 py-3 whitespace-nowrap">
                                @if ($user->game_synced_at)
                                    <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-700" title="Xác nhận {{ $user->game_synced_at->format('d/m/Y H:i') }}">✔ Đã có</span>
                                @else
                                    <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-amber-100 text-amber-700">⚠ Chưa có</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap">
                                @if ($user->status === 'active')
                                    <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-700">Hoạt động</span>
                                @else
                                    <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-700">Đã khoá</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('admin.users.show', $user) }}" class="btn-xs btn-xs-primary">Chi tiết</a>

                                @if (! ($isCurrentSupport && $isAdminUser))
                                    @php
                                        $toggleConfirm = $user->status === 'active'
                                            ? ($user->phone
                                                ? "Khoá tài khoản {$user->username} và TẤT CẢ các tài khoản chung SĐT ({$user->phone})?\n\nHệ thống sẽ lưu lại mật khẩu cũ và đổi sang mật khẩu ngẫu nhiên mới trên cả web & game cho tất cả tài khoản này."
                                                : "Khoá tài khoản {$user->username}?\n\nHệ thống sẽ lưu lại mật khẩu cũ và đổi sang mật khẩu ngẫu nhiên mới trên cả web & game.")
                                            : ($user->pre_lock_plain_password
                                                ? "Mở khoá tài khoản {$user->username}?\n\nLƯU Ý: Chỉ mở khoá riêng tài khoản này (các tài khoản khác chung SĐT vẫn giữ nguyên trạng thái).\nHệ thống sẽ tự động khôi phục lại mật khẩu cũ trước khi khoá ('{$user->pre_lock_plain_password}') trên cả web và game."
                                                : "Mở khoá tài khoản {$user->username}?\n\nLƯU Ý: Chỉ mở khoá riêng tài khoản này.");
                                    @endphp
                                    <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}" class="inline-block ml-2"
                                          onsubmit="return confirm('{{ addslashes($toggleConfirm) }}');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn-xs {{ $user->status === 'active' ? 'btn-xs-danger' : 'btn-xs-success' }}">
                                            {{ $user->status === 'active' ? 'Khoá' : 'Mở khoá' }}
                                        </button>
                                    </form>
                                @else
                                    <span class="ml-2 text-xs text-gray-400 italic" title="Support không thể khoá tài khoản Admin">Được bảo vệ</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="px-5 py-6 text-center text-gray-400">Không tìm thấy người dùng nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $users->links() }}</div>

        {{-- Modal Đổi Mật Khẩu Nhanh --}}
        <div x-show="modalOpen"
             class="fixed inset-0 z-50 overflow-y-auto"
             style="display: none;"
             aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
                <div x-show="modalOpen"
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     @click="closeModal()"
                     class="fixed inset-0 bg-gray-500/75 transition-opacity backdrop-blur-xs"></div>

                <div x-show="modalOpen"
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     class="relative inline-block w-full max-w-md p-4 sm:p-6 my-4 sm:my-8 overflow-hidden text-left align-middle bg-white rounded-2xl shadow-2xl transform transition-all border border-gray-100">

                    <div class="flex items-center justify-between border-b pb-3 mb-4">
                        <div>
                            <h3 class="text-base font-bold text-gray-900" id="modal-title">
                                Đổi mật khẩu nhanh
                            </h3>
                            <p class="text-xs text-gray-500 mt-0.5">
                                Tài khoản: <span class="font-bold text-indigo-600" x-text="modalUser.username"></span>
                                (<span x-text="modalUser.name"></span>)
                            </p>
                        </div>
                        <button type="button" @click="closeModal()" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg hover:bg-gray-100">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="space-y-4">
                        {{-- Thông báo lỗi nếu có --}}
                        <div x-show="modalError" x-text="modalError"
                             class="p-3 text-xs text-red-700 bg-red-50 border border-red-200 rounded-lg"
                             style="display: none;"></div>

                        <div class="text-xs text-amber-700 bg-amber-50 p-2.5 rounded-lg border border-amber-200 flex items-start gap-2">
                            <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
                            </svg>
                            <span>Mật khẩu sẽ được cập nhật đồng thời trên <strong>Web</strong> và trong <strong>Game</strong>.</span>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">
                                Mật khẩu mới <span class="text-red-500">*</span>
                            </label>
                            <div class="relative flex items-center">
                                <input :type="showNewPw ? 'text' : 'password'"
                                       x-model="modalPassword"
                                       @keydown.enter.prevent="submitChangePassword()"
                                       placeholder="Tối thiểu 6 ký tự..."
                                       autocomplete="off"
                                       class="w-full rounded-lg border-gray-300 pr-24 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 font-mono">
                                <div class="absolute right-1.5 flex items-center gap-1">
                                    <button type="button" @click="showNewPw = !showNewPw"
                                            class="p-1 text-gray-400 hover:text-gray-600 rounded"
                                            :title="showNewPw ? 'Ẩn' : 'Hiện'">
                                        <svg x-show="!showNewPw" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <svg x-show="showNewPw" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display: none;">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                        </svg>
                                    </button>
                                    <button type="button" @click="generateRandomPassword()"
                                            class="px-1.5 py-1 text-[11px] font-medium bg-gray-100 hover:bg-gray-200 text-gray-700 rounded transition-colors"
                                            title="Tạo mật khẩu ngẫu nhiên">
                                        Random
                                    </button>
                                </div>
                            </div>
                            <p class="text-[11px] text-gray-500 mt-1">Từ 6 đến 32 ký tự.</p>
                        </div>
                    </div>

                    <div class="mt-6 flex flex-col sm:flex-row items-stretch sm:items-center justify-end gap-2 border-t pt-4">
                        <button type="button" @click="closeModal()"
                                class="btn-sm btn-secondary w-full sm:w-auto text-center"
                                :disabled="isSubmitting">
                            Huỷ
                        </button>
                        <button type="button" @click="submitChangePassword()"
                                class="btn-sm btn-primary w-full sm:w-auto text-center min-w-[130px]"
                                :disabled="isSubmitting || modalPassword.trim().length < 6">
                            <svg x-show="isSubmitting" class="w-4 h-4 animate-spin -ml-1 mr-1" fill="none" viewBox="0 0 24 24" style="display: none;">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span x-text="isSubmitting ? 'Đang đồng bộ...' : 'Lưu mật khẩu'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>
