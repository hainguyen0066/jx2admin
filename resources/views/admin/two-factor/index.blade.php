<x-admin-layout>
    <x-slot name="header">Bảo mật 2FA</x-slot>

    <div class="grid max-w-5xl gap-6 lg:grid-cols-[1fr_20rem]">
        @if (! $enabled)
            <section class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <h2 class="text-base font-semibold text-gray-800">Bật xác thực 2 lớp (Google Authenticator)</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700">Đang tắt</span>
                </div>
                <div class="p-6 space-y-6">
                    <div class="flex flex-col items-center gap-4 rounded-lg bg-gray-50 border border-gray-200 p-4 sm:flex-row sm:items-start">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data={{ urlencode($qrUri) }}"
                             alt="QR 2FA" width="180" height="180"
                             class="shrink-0 rounded-lg bg-white p-2 border border-gray-200">
                        <div class="min-w-0 space-y-2 text-sm text-gray-700">
                            <p class="font-semibold text-gray-900">1. Quét mã QR bằng Google Authenticator / Authy</p>
                            <p class="text-gray-600">Nếu không quét được QR, bạn nhập thủ công mã bí mật (Setup key) bên dưới:</p>
                            <div class="rounded-md bg-white px-3 py-2 font-mono text-sm font-bold tracking-wider text-gray-900 border border-gray-300 select-all break-all">
                                {{ $pendingSecret }}
                            </div>
                            <p class="text-xs text-gray-500">2. Nhập mật khẩu hiện tại và mã 6 số hiện trên ứng dụng để kích hoạt.</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.two-factor.enable') }}" class="space-y-4">
                        @csrf
                        <div>
                            <label for="current_password" class="block text-sm font-medium text-gray-700 mb-1">Mật khẩu hiện tại</label>
                            <input id="current_password" type="password" name="current_password" required autocomplete="current-password"
                                   class="w-full px-3 py-2 border rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 {{ $errors->has('current_password') ? 'border-red-400' : 'border-gray-300' }}">
                            @error('current_password')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="code" class="block text-sm font-medium text-gray-700 mb-1">Mã 6 số từ ứng dụng</label>
                            <input id="code" type="text" name="code" required autocomplete="one-time-code" placeholder="123456"
                                   class="w-full px-3 py-2 border rounded-md text-sm font-mono tracking-wider focus:outline-none focus:ring-2 focus:ring-indigo-500 {{ $errors->has('code') ? 'border-red-400' : 'border-gray-300' }}">
                            @error('code')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit" class="px-4 py-2 rounded-md text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 transition">
                            Kích hoạt 2FA
                        </button>
                    </form>
                </div>
            </section>
        @else
            <div class="space-y-6">
                <section class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                        <h2 class="text-base font-semibold text-gray-800">Xác thực 2 lớp (2FA)</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800">Đang bật</span>
                    </div>
                    <div class="p-6 space-y-4">
                        <p class="text-sm text-gray-700">
                            Tài khoản quản trị của bạn đang được bảo vệ bằng 2FA. Lưu lại các <strong>mã dự phòng</strong> bên dưới (mỗi mã dùng được 1 lần nếu bạn mất điện thoại):
                        </p>
                        <div class="grid grid-cols-2 gap-2 rounded-lg bg-gray-50 border border-gray-200 p-3 font-mono text-sm font-semibold text-gray-900 sm:grid-cols-4">
                            @forelse ($recoveryCodes as $rc)
                                <div class="rounded bg-white px-2.5 py-1.5 text-center border border-gray-200 select-all">{{ $rc }}</div>
                            @empty
                                <p class="col-span-full text-xs text-gray-500">Không còn mã dự phòng nào.</p>
                            @endforelse
                        </div>

                        <form method="POST" action="{{ route('admin.two-factor.recovery') }}" class="flex flex-wrap items-end gap-3 border-t border-gray-100 pt-4">
                            @csrf
                            <div class="min-w-52 flex-1">
                                <label for="regen_password" class="block text-sm font-medium text-gray-700 mb-1">Mật khẩu hiện tại (để tạo lại mã dự phòng)</label>
                                <input id="regen_password" type="password" name="current_password" required autocomplete="current-password"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                @error('current_password')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <button type="submit" class="px-4 py-2 rounded-md text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 border border-gray-300 transition">
                                Tạo bộ mã dự phòng mới
                            </button>
                        </form>
                    </div>
                </section>

                <section class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h2 class="text-base font-semibold text-red-700">Tắt xác thực 2 lớp</h2>
                    </div>
                    <form method="POST" action="{{ route('admin.two-factor.disable') }}" class="p-6 space-y-4">
                        @csrf
                        <div>
                            <label for="disable_password" class="block text-sm font-medium text-gray-700 mb-1">Mật khẩu hiện tại</label>
                            <input id="disable_password" type="password" name="current_password" required autocomplete="current-password"
                                   class="w-full px-3 py-2 border rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-red-500 {{ $errors->has('current_password') ? 'border-red-400' : 'border-gray-300' }}">
                            @error('current_password')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="disable_code" class="block text-sm font-medium text-gray-700 mb-1">Mã 6 số hoặc mã dự phòng</label>
                            <input id="disable_code" type="text" name="code" required autocomplete="one-time-code" placeholder="123456 hoặc XXXX-XXXX"
                                   class="w-full px-3 py-2 border rounded-md text-sm font-mono tracking-wider focus:outline-none focus:ring-2 focus:ring-red-500 {{ $errors->has('code') ? 'border-red-400' : 'border-gray-300' }}">
                            @error('code')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <button type="submit" class="px-4 py-2 rounded-md text-sm font-medium text-white bg-red-600 hover:bg-red-700 transition">
                            Tắt 2FA
                        </button>
                    </form>
                </section>
            </div>
        @endif

        <aside class="space-y-4">
            <div class="rounded-lg bg-white border border-gray-200 p-4 text-sm text-gray-700 shadow-sm">
                <p class="font-semibold text-gray-900">Lưu ý bảo mật</p>
                <ul class="mt-2 list-disc space-y-1.5 pl-5 text-xs text-gray-600">
                    <li>Khuyên dùng Google Authenticator hoặc Authy trên điện thoại.</li>
                    <li>Hãy lưu 8 mã dự phòng ở nơi an toàn ngoài máy chủ.</li>
                    <li>Nếu mất cả điện thoại lẫn mã dự phòng, quản trị viên có thể xóa cột <code class="bg-gray-100 px-1 rounded">two_factor_confirmed_at</code> trong database để mở lại.</li>
                </ul>
            </div>
        </aside>
    </div>
</x-admin-layout>

