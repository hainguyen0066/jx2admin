<x-admin-layout>
    <x-slot name="header">Chi tiết Lệnh Kick Game #{{ $log->id }}</x-slot>

    <div class="mb-4">
        <a href="{{ route('admin.game-kicks.index') }}" class="text-sm text-indigo-600 hover:underline">&larr; Quay lại danh sách</a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Thông tin lệnh kick --}}
        <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-100">
            <h2 class="font-semibold text-gray-800 text-base mb-4">Thông tin lệnh kick</h2>
            <div class="overflow-x-auto">
                <table class="text-sm w-full min-w-[300px]">
                <tbody class="divide-y divide-gray-100">
                    <tr><td class="py-2.5 pr-4 text-gray-500 w-44 font-medium">Thời gian thực hiện</td><td class="py-2.5">{{ $log->created_at->format('d/m/Y H:i:s') }}</td></tr>
                    <tr><td class="py-2.5 pr-4 text-gray-500 font-medium">Tài khoản / Nhân vật</td><td class="py-2.5 font-bold text-gray-900">{{ $log->name }}</td></tr>
                    <tr><td class="py-2.5 pr-4 text-gray-500 font-medium">Loại kick</td><td class="py-2.5">{{ $log->typeText }} ({{ $log->type }})</td></tr>
                    <tr><td class="py-2.5 pr-4 text-gray-500 font-medium">Người thực hiện</td><td class="py-2.5 font-semibold text-gray-800">{{ $log->by }}</td></tr>
                    <tr><td class="py-2.5 pr-4 text-gray-500 font-medium">Lý do kick</td><td class="py-2.5">{{ $log->reason ?: '—' }}</td></tr>
                    <tr><td class="py-2.5 pr-4 text-gray-500 font-medium">Mã Nonce</td><td class="py-2.5 font-mono text-xs">{{ $log->nonce }}</td></tr>
                    <tr>
                        <td class="py-2.5 pr-4 text-gray-500 font-medium">Trạng thái</td>
                        <td class="py-2.5">
                            @if ($log->code === '1')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                    Đã kick thành công
                                </span>
                            @elseif ($log->code === '0')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                                    Đang xử lý (Pending)
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-800 border border-rose-200">
                                    Không thành công / Offline
                                </span>
                            @endif
                        </td>
                    </tr>
                    <tr><td class="py-2.5 pr-4 text-gray-500 font-medium">Mã kết quả (Result)</td><td class="py-2.5 font-mono text-xs font-semibold text-gray-800">{{ $log->result ?? '—' }}</td></tr>
                    <tr><td class="py-2.5 pr-4 text-gray-500 font-medium">Thông báo GameServer</td><td class="py-2.5 text-gray-800">{{ $log->msg ?: '—' }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Thông tin từ GameServer & User --}}
        <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-100">
            <h2 class="font-semibold text-gray-800 text-base mb-4">Phản hồi từ GameServer & Tài khoản</h2>
            <div class="overflow-x-auto">
                <table class="text-sm w-full min-w-[300px]">
                <tbody class="divide-y divide-gray-100">
                    <tr><td class="py-2.5 pr-4 text-gray-500 w-44 font-medium">ID API GameServer</td><td class="py-2.5 font-mono text-xs">{{ $log->api_id ?: '—' }}</td></tr>
                    <tr><td class="py-2.5 pr-4 text-gray-500 font-medium">ID GameServer (GS)</td><td class="py-2.5">{{ $log->gs_id ? 'GS #' . $log->gs_id : '—' }}</td></tr>
                    <tr><td class="py-2.5 pr-4 text-gray-500 font-medium">Tên nhân vật nhận diện</td><td class="py-2.5 font-semibold text-gray-900">{{ $log->role_name ?: '—' }}</td></tr>
                    <tr><td class="py-2.5 pr-4 text-gray-500 font-medium">Target tài khoản</td><td class="py-2.5 font-mono text-xs">{{ $log->target ?: '—' }}</td></tr>
                    <tr><td class="py-2.5 pr-4 text-gray-500 font-medium">Ghi chú (Note)</td><td class="py-2.5">{{ $log->note ?: '—' }}</td></tr>
                    <tr>
                        <td class="py-2.5 pr-4 text-gray-500 font-medium">Lệnh gộp (Reused)</td>
                        <td class="py-2.5">{{ $log->reused ? 'Có (gộp lệnh)' : 'Không (lệnh mới)' }}</td>
                    </tr>
                    <tr>
                        <td class="py-2.5 pr-4 text-gray-500 font-medium">Người dùng trên web</td>
                        <td class="py-2.5">
                            @if ($log->user)
                                <a href="{{ route('admin.users.show', $log->user) }}" class="text-indigo-600 font-medium hover:underline">
                                    {{ $log->user->username }} (ID #{{ $log->user->id }}) &rarr;
                                </a>
                                <span class="text-xs text-gray-400 block">SĐT: {{ $log->user->phone ?: 'Chưa có' }}</span>
                            @else
                                <span class="text-gray-400">Không liên kết user web</span>
                            @endif
                        </td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Dữ liệu JSON phản hồi gốc (Raw Response) --}}
    <div class="bg-white shadow-sm rounded-lg p-6 mt-6 border border-gray-100">
        <h2 class="font-semibold text-gray-800 text-base mb-4">
            Dữ liệu phản hồi gốc từ API GameServer (Raw JSON)
        </h2>
        @if (!empty($log->raw_response))
            <pre class="bg-gray-50 border border-gray-200 rounded-md p-4 text-xs font-mono break-all whitespace-pre-wrap text-gray-800">{{ json_encode($log->raw_response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
        @else
            <p class="text-sm text-gray-400">Không có dữ liệu phản hồi thô.</p>
        @endif
    </div>
</x-admin-layout>
