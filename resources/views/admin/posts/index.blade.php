<x-admin-layout>
    <x-slot name="header">Bài viết</x-slot>

    <div class="mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        {{-- Bộ lọc --}}
        <form method="GET" action="{{ route('admin.posts.index') }}" class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2 w-full sm:w-auto">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Tìm tiêu đề..."
                   class="rounded-md border-gray-300 shadow-sm text-sm w-full sm:w-auto">
            <select name="category_id" class="rounded-md border-gray-300 shadow-sm text-sm w-full sm:w-auto">
                <option value="">Tất cả danh mục</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <select name="status" class="rounded-md border-gray-300 shadow-sm text-sm w-full sm:w-auto">
                <option value="">Tất cả trạng thái</option>
                <option value="published" @selected(request('status') === 'published')>Đã đăng</option>
                <option value="draft" @selected(request('status') === 'draft')>Nháp</option>
            </select>
            <select name="pinned" class="rounded-md border-gray-300 shadow-sm text-sm w-full sm:w-auto">
                <option value="">Ghim bài: Tất cả</option>
                <option value="1" @selected(request('pinned') === '1')>📌 Chỉ bài đã ghim</option>
                <option value="0" @selected(request('pinned') === '0')>Chưa ghim</option>
            </select>
            <button type="submit" class="btn btn-dark w-full sm:w-auto">Lọc</button>
        </form>

        <a href="{{ route('admin.posts.create') }}" class="btn btn-primary w-full sm:w-auto text-center shrink-0">
            + Viết bài mới
        </a>
    </div>

    <div class="bg-white shadow-sm rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500 text-left">
                <tr>
                    <th class="px-5 py-3 w-20">Ảnh</th>
                    <th class="px-5 py-3">Tiêu đề</th>
                    <th class="px-5 py-3">Danh mục</th>
                    <th class="px-5 py-3">Tác giả</th>
                    <th class="px-5 py-3">Ngày đăng</th>
                    <th class="px-5 py-3">Trạng thái</th>
                    <th class="px-5 py-3 text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse ($posts as $post)
                    @php $isPinned = (bool) $post->is_pinned; @endphp
                    <tr class="{{ $isPinned ? 'bg-amber-50/40 hover:bg-amber-50/70' : 'hover:bg-gray-50' }} transition-colors">
                        <td class="px-5 py-3">
                            @if ($post->thumbnail)
                                <img src="{{ str_starts_with($post->thumbnail, 'http') ? $post->thumbnail : Storage::disk('public')->url($post->thumbnail) }}" alt=""
                                     class="w-14 h-10 object-cover rounded">
                            @else
                                <div class="w-14 h-10 bg-gray-100 rounded"></div>
                            @endif
                        </td>
                        <td class="px-5 py-3">
                            <span class="font-medium text-gray-800">{{ $post->title }}</span>
                            @if ($isPinned)
                                <span class="ml-1.5 inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-300 shadow-xs">
                                    📌 Đã ghim
                                </span>
                            @endif
                            @if ($post->is_featured)
                                <span class="ml-1 inline-block px-1.5 py-0.5 rounded text-xs bg-amber-100 text-amber-700">
                                    Nổi bật
                                </span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-gray-500">{{ $post->categories->pluck('name')->join(', ') }}</td>
                        <td class="px-5 py-3 text-gray-500">{{ $post->author?->name }}</td>
                        <td class="px-5 py-3 text-gray-500">{{ $post->published_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td class="px-5 py-3">
                            @if ($post->status === 'published')
                                <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-700">Đã đăng</span>
                            @else
                                <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-600">Nháp</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-right whitespace-nowrap">
                            {{-- Ghim / Bỏ ghim nhanh --}}
                            <form method="POST" action="{{ route('admin.posts.toggle-pin', $post) }}" class="inline"
                                  onsubmit="return confirm('{{ $isPinned ? 'Bỏ ghim bài viết này?' : 'Ghim bài viết này lên đầu trang?' }}');">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="btn-xs {{ $isPinned ? 'btn-xs-warning font-bold' : 'btn-xs-secondary' }}"
                                        title="{{ $isPinned ? 'Bỏ ghim bài viết' : 'Ghim bài viết lên đầu' }}">
                                    📌 {{ $isPinned ? 'Bỏ ghim' : 'Ghim' }}
                                </button>
                            </form>

                            {{-- Nút sửa --}}
                            <a href="{{ route('admin.posts.edit', $post) }}" class="btn-xs btn-xs-primary ml-1.5">
                                Sửa
                            </a>

                            {{-- Nút xoá --}}
                            <form method="POST" action="{{ route('admin.posts.destroy', $post) }}" class="inline ml-1.5"
                                  onsubmit="return confirm('Xoá bài viết «{{ addslashes($post->title) }}»?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-xs btn-xs-danger">Xoá</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-6 text-center text-gray-400">Chưa có bài viết nào.</td></tr>
                @endforelse
            </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $posts->links() }}</div>
</x-admin-layout>
