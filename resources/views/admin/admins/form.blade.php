<x-admin-layout>
    <x-slot name="header">{{ $isEdit ? 'Sửa tài khoản quản trị: ' . $admin->name : 'Thêm tài khoản quản trị mới' }}</x-slot>

    <div class="max-w-2xl">

        <div class="bg-white shadow-sm rounded-lg p-4 sm:p-6">
            <form method="POST" action="{{ $isEdit ? route('admin.admins.update', $admin) : route('admin.admins.store') }}">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="space-y-4">
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Họ tên *</label>
                        <input type="text" id="name" name="name" value="{{ old('name', $admin->name) }}" required
                               placeholder="Ví dụ: Nguyễn Văn A"
                               class="w-full rounded-md border-gray-300 shadow-sm text-sm">
                        @error('name')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email đăng nhập *</label>
                        <input type="email" id="email" name="email" value="{{ old('email', $admin->email) }}" required
                               placeholder="support@domain.com"
                               class="w-full rounded-md border-gray-300 shadow-sm text-sm">
                        @error('email')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="role" class="block text-sm font-medium text-gray-700 mb-1">Vai trò / Phân quyền *</label>
                        @php $currentRole = old('role', $admin->role ?? 'support'); @endphp
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-2">
                            <label class="p-3.5 border rounded-lg cursor-pointer transition-all flex items-start gap-3
                                          {{ $currentRole === 'support' ? 'border-blue-500 bg-blue-50/50 ring-1 ring-blue-500' : 'border-gray-200 hover:border-gray-300' }}">
                                <input type="radio" name="role" value="support" @checked($currentRole === 'support')
                                       class="mt-1 text-blue-600 focus:ring-blue-500">
                                <div>
                                    <div class="font-semibold text-sm text-gray-800 flex items-center gap-1.5">
                                        🎧 Hỗ trợ viên (Support)
                                    </div>
                                    <p class="text-xs text-gray-500 mt-1">
                                        • <strong>Không</strong> xem báo cáo tổng hợp & doanh thu.<br>
                                        • <strong>Không</strong> có quyền nạp tiền / nạp KNB cho người chơi.<br>
                                        • <strong>Không</strong> xem pass, không đổi pass tài khoản cấp Admin.<br>
                                        • Thao tác hỗ trợ với tài khoản người chơi (user).
                                    </p>
                                </div>
                            </label>

                            <label class="p-3.5 border rounded-lg cursor-pointer transition-all flex items-start gap-3
                                          {{ $currentRole === 'admin' ? 'border-red-500 bg-red-50/50 ring-1 ring-red-500' : 'border-gray-200 hover:border-gray-300' }}">
                                <input type="radio" name="role" value="admin" @checked($currentRole === 'admin')
                                       class="mt-1 text-red-600 focus:ring-red-500">
                                <div>
                                    <div class="font-semibold text-sm text-gray-800 flex items-center gap-1.5">
                                        👑 Quản trị viên (Admin)
                                    </div>
                                    <p class="text-xs text-gray-500 mt-1">
                                        • Toàn quyền quản trị hệ thống.<br>
                                        • Xem báo cáo tổng hợp, doanh thu.<br>
                                        • Quản trị tài khoản admin, xem/đổi pass mọi user.<br>
                                        • Quản lý cấu hình website.
                                    </p>
                                </div>
                            </label>
                        </div>
                        @error('role')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-1">
                            {{ $isEdit ? 'Mật khẩu mới (bỏ trống nếu không đổi)' : 'Mật khẩu đăng nhập *' }}
                        </label>
                        <input type="password" id="password" name="password" {{ $isEdit ? '' : 'required' }}
                               placeholder="Tối thiểu 6 ký tự" autocomplete="new-password"
                               class="w-full rounded-md border-gray-300 shadow-sm text-sm">
                        @error('password')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="mt-6 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    <button type="submit" class="btn btn-primary w-full sm:w-auto text-center">
                        {{ $isEdit ? 'Cập nhật tài khoản' : 'Tạo tài khoản' }}
                    </button>
                    <a href="{{ route('admin.admins.index') }}" class="btn btn-secondary w-full sm:w-auto text-center">Huỷ</a>
                </div>
            </form>
        </div>
    </div>
</x-admin-layout>
