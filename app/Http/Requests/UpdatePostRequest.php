<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Validate cập nhật bài viết.
 */
class UpdatePostRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    /**
     * Chuẩn hoá slug trước khi validate:
     * - Nếu admin chủ động nhập slug: chuyển thành slug chuẩn (Str::slug).
     * - Nếu admin để trống slug: giữ nguyên slug hiện tại của bài viết,
     *   TUYỆT ĐỐI không tự động sinh lại theo tiêu đề mới để tránh nhảy link.
     */
    protected function prepareForValidation(): void
    {
        $currentPost = $this->route('post');
        $fallbackSlug = $currentPost instanceof \App\Models\Post
            ? $currentPost->slug
            : ($currentPost ? \App\Models\Post::find($currentPost)?->slug : null);

        $slugInput = trim((string) $this->input('slug'));

        $this->merge([
            'slug' => $slugInput !== '' ? Str::slug($slugInput) : $fallbackSlug,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $postId = $this->route('post') instanceof \App\Models\Post
            ? $this->route('post')->id
            : $this->route('post');

        return [
            'title' => ['required', 'string', 'max:191'],
            'slug' => ['required', 'string', 'max:191', Rule::unique('posts', 'slug')->ignore($postId)],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['nullable', 'string'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'status' => ['required', 'in:draft,published'],
            'is_pinned' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'meta_title' => ['nullable', 'string', 'max:191'],
            'meta_description' => ['nullable', 'string', 'max:191'],
            'meta_keywords' => ['nullable', 'string', 'max:191'],
            'category_ids' => ['required', 'array', 'min:1'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_ids.required' => 'Bài viết phải thuộc ít nhất 1 danh mục.',
        ];
    }
}
