<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Models\Category;
use App\Models\Post;
use App\Services\AnthropicService;
use App\Services\CdnService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * CRUD bài viết + upload ảnh cho editor + AI hỗ trợ viết bài (Claude).
 */
class PostController extends Controller
{
    /**
     * Danh sách bài viết, lọc theo từ khoá / danh mục / trạng thái.
     */
    public function index(Request $request): View
    {
        $posts = Post::query()
            ->with(['categories', 'author'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $query->where('title', 'like', '%' . $request->string('q') . '%');
            })
            ->when($request->filled('category_id'), function ($query) use ($request) {
                $query->whereHas('categories', fn ($q) => $q->where('categories.id', $request->integer('category_id')));
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status'));
            })
            ->when($request->filled('pinned'), function ($query) use ($request) {
                $query->where('is_pinned', $request->boolean('pinned'));
            })
            ->orderByDesc('is_pinned')
            ->latest('published_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.posts.index', [
            'posts' => $posts,
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * Ghim / Bỏ ghim bài viết lên đầu.
     */
    public function togglePin(Post $post): RedirectResponse
    {
        $newPinned = !$post->is_pinned;
        $post->update([
            'is_pinned' => $newPinned,
        ]);

        return back()->with('status', $newPinned ? 'Đã ghim bài viết lên đầu.' : 'Đã bỏ ghim bài viết.');
    }

    /**
     * Form tạo bài viết.
     */
    public function create(): View
    {
        return view('admin.posts.form', [
            'post' => new Post(),
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * Lưu bài viết mới: upload thumbnail lên CDN, gán tác giả, sync danh mục.
     */
    public function store(StorePostRequest $request, CdnService $cdn): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('thumbnail')) {
            try {
                $data['thumbnail'] = $cdn->upload($request->file('thumbnail'));
            } catch (\RuntimeException $e) {
                return back()->withInput()->with('error', 'Upload thumbnail thất bại: ' . $e->getMessage());
            }
        }

        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        $post = new Post($data);
        $post->author_id = auth('admin')->id();
        $post->save();

        $post->categories()->sync($data['category_ids']);

        return redirect()
            ->route('admin.posts.index')
            ->with('status', 'Đã tạo bài viết.');
    }

    /**
     * Form sửa bài viết.
     */
    public function edit(Post $post): View
    {
        return view('admin.posts.form', [
            'post' => $post->load('categories'),
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * Cập nhật bài viết: upload thumbnail mới lên CDN nếu có, sync danh mục.
     */
    public function update(UpdatePostRequest $request, Post $post, CdnService $cdn): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('thumbnail')) {
            try {
                $data['thumbnail'] = $cdn->upload($request->file('thumbnail'));
                // Xoá ảnh cũ nếu là local storage (không xoá CDN cũ để tránh mất ảnh đang dùng)
                if ($post->thumbnail && !str_starts_with($post->thumbnail, 'http')) {
                    Storage::disk('public')->delete($post->thumbnail);
                }
            } catch (\RuntimeException $e) {
                return back()->withInput()->with('error', 'Upload thumbnail thất bại: ' . $e->getMessage());
            }
        } else {
            unset($data['thumbnail']);
        }

        if ($data['status'] === 'published' && empty($data['published_at']) && $post->published_at === null) {
            $data['published_at'] = now();
        }

        $post->update($data);
        $post->categories()->sync($data['category_ids']);

        return redirect()
            ->route('admin.posts.index')
            ->with('status', 'Đã cập nhật bài viết.');
    }

    /**
     * Xoá bài viết kèm thumbnail.
     */
    public function destroy(Post $post): RedirectResponse
    {
        if ($post->thumbnail) {
            Storage::disk('public')->delete($post->thumbnail);
        }

        $post->delete(); // pivot category_post tự xoá nhờ cascadeOnDelete

        return redirect()
            ->route('admin.posts.index')
            ->with('status', 'Đã xoá bài viết.');
    }

    /**
     * Endpoint upload ảnh chèn trong nội dung CKEditor 4 (tab "Tải lên" của hộp thoại Ảnh, dán/kéo thả ảnh).
     * Ảnh được upload lên CDN. CKEditor gửi file ở field "upload" và đọc JSON
     * {"uploaded":1,"url":...} / {"uploaded":0,"error":{"message":...}}.
     */
    public function uploadImage(Request $request, CdnService $cdn): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            // gif: CDN server đã cho phép (cdn-server/config.php); giới hạn 5MB khớp max_size của CDN.
            'upload' => ['required', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
        ], [
            'upload.required' => 'Chưa chọn ảnh.',
            'upload.image'    => 'File tải lên không phải ảnh.',
            'upload.mimes'    => 'Chỉ nhận ảnh JPG, PNG, GIF hoặc WEBP.',
            'upload.max'      => 'Ảnh tối đa 5MB.',
        ]);

        // Lỗi phải trả HTTP 200: gặp mã 4xx CKEditor chỉ hiện "HTTP error", không đọc message trong body.
        if ($validator->fails()) {
            return response()->json(['uploaded' => 0, 'error' => ['message' => $validator->errors()->first('upload')]]);
        }

        try {
            $url = $cdn->upload($request->file('upload'));
        } catch (\RuntimeException $e) {
            return response()->json(['uploaded' => 0, 'error' => ['message' => $e->getMessage()]]);
        }

        return response()->json([
            'uploaded' => 1,
            'fileName' => basename((string) parse_url($url, PHP_URL_PATH)),
            'url'      => $url,
        ]);
    }

    /**
     * AI hỗ trợ viết bài: nhận chủ đề, gọi Claude, trả HTML cho editor.
     * Route đã gắn throttle để giới hạn tần suất gọi API.
     */
    public function aiGenerate(Request $request, AnthropicService $anthropic): JsonResponse
    {
        $validated = $request->validate([
            'topic' => ['required', 'string', 'max:255'],
        ]);

        try {
            $content = $anthropic->generateContent($validated['topic']);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['content' => $content]);
    }

    /**
     * Nút "AI soạn lại" trên thanh công cụ editor (bài viết, content block): nhận HTML đang có
     * (toàn bài hoặc phần bôi đen), gọi Claude soạn lại theo kiểu đã chọn, trả HTML mới.
     */
    public function aiRewrite(Request $request, AnthropicService $anthropic): JsonResponse
    {
        $validated = $request->validate([
            'content'     => ['required', 'string', 'max:100000'],
            'mode'        => ['required', Rule::in(array_keys(AnthropicService::REWRITE_MODES))],
            'instruction' => ['nullable', 'string', 'max:500'],
            'fragment'    => ['boolean'],
        ], [
            'content.required' => 'Editor chưa có nội dung để soạn lại.',
            'content.max'      => 'Nội dung quá dài, hãy bôi đen từng phần rồi soạn lại từng phần.',
        ]);

        // Bài dài có thể mất 1-2 phút: nới giới hạn thời gian chạy của PHP hơn timeout gọi API (120s).
        @set_time_limit(180);

        try {
            $content = $anthropic->rewriteContent(
                $validated['content'],
                $validated['mode'],
                $validated['instruction'] ?? null,
                (bool) ($validated['fragment'] ?? false),
            );
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['content' => $content]);
    }

    /**
     * Thư mục lưu thumbnail theo năm/tháng cho dễ quản lý.
     */
    private function thumbnailDir(): string
    {
        return 'posts/thumbnails/' . date('Y/m');
    }
}
