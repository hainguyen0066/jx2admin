<x-admin-layout>
    <x-slot name="header">Tài khoản Quản trị & Hỗ trợ</x-slot>


    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">
        <form method="GET" action="{{ route('admin.admins.index') }}" class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2 w-full sm:w-auto">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Tìm tên / email quản trị..."
                   class="rounded-md border-gray-300 shadow-sm text-sm w-full sm:w-64">
            <select name="role" class="rounded-md border-gray-300 shadow-sm text-sm w-full sm:w-auto">
                <option value="">Tất cả vai trò</option>
                <option value="admin" @selected(request('role') === 'admin')>Quản trị viên (Admin)</option>
                <option value="support" @selected(request('role') === 'support')>Hỗ trợ viên (Support)</option>
            </select>
            <button type="submit" class="btn btn-dark w-full sm:w-auto">Lọc</button>
        </form>

        <a href="{{ route('admin.admins.create') }}" class="btn btn-primary w-full sm:w-auto text-center shrink-0">
            + Thêm tài khoản quản trị
        </a>
    </div>

    <div class="bg-white shadow-sm rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500 text-left">
                <tr>
                    <th class="px-5 py-3 w-16">ID</th>
                    <th class="px-5 py-3">Họ tên</th>
                    <th class="px-5 py-3">Email đăng nhập</th>
                    <th class="px-5 py-3">Vai trò</th>
                    <th class="px-5 py-3">Quyền hạn tóm tắt</th>
                    <th class="px-5 py-3">Ngày tạo</th>
                    <th class="px-5 py-3 text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse ($admins as $item)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-5 py-3 text-gray-500">{{ $item->id }}</td>
                        <td class="px-5 py-3 font-medium text-gray-800">
                            {{ $item->name }}
                            @if ($item->id === auth('admin')->id())
                                <span class="ml-1 text-xs text-indigo-600 font-semibold">(Bạn)</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-gray-600 font-mono text-xs">{{ $item->email }}</td>
                        <td class="px-5 py-3">
                            @if ($item->isAdmin())
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-800 border border-red-200">
                                    👑 Quản trị viên (Admin)
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800 border border-blue-200">
                                    🎧 Hỗ trợ viên (Support)
                                </span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-xs text-gray-500">
                            @if ($item->isAdmin())
                                <span class="text-emerald-700 font-medium">Toàn quyền hệ thống</span> (báo cáo, doanh thu, xem/đổi pass, cấu hình)
                            @else
                                <span class="text-blue-700 font-medium">Hỗ trợ người chơi</span> (không xem báo cáo, không xem/đổi pass user admin)
                            @endif
                        </td>
                        <td class="px-5 py-3 text-gray-500">{{ $item->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td class="px-5 py-3 text-right whitespace-nowrap">
                            <a href="{{ route('admin.admins.edit', $item) }}" class="btn-xs btn-xs-primary">Sửa</a>

                            @if ($item->id !== auth('admin')->id())
                                <form method="POST" action="{{ route('admin.admins.destroy', $item) }}" class="inline-block ml-1.5"
                                      onsubmit="return confirm('Bạn có chắc muốn xoá tài khoản quản trị «{{ $item->name }} ({{ $item->email }})»?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-xs btn-xs-danger">Xoá</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-6 text-center text-gray-400">Không tìm thấy tài khoản quản trị nào.</td></tr>
                @endforelse
            </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $admins->links() }}</div>
</x-admin-layout>
