<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Setting;
use App\Services\CdnService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Editor CKEditor 4 của form bài viết / content block: nút "AI soạn lại" và upload ảnh lên CDN.
 */
class PostEditorTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Admin
    {
        return Admin::query()->create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret-password']);
    }

    public function test_post_and_block_forms_load_ckeditor4_with_ai_rewrite(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->get(route('admin.posts.create'))->assertOk()
            ->assertSee('vendor/ckeditor/4.11.4/ckeditor.js', false)
            ->assertSee('js/ckeditor/airewrite', false)
            ->assertSee(json_encode(route('admin.posts.ai-rewrite')), false)
            ->assertSee('id="btn-ai-rewrite"', false)
            ->assertSee('"proofread":', false)
            ->assertSee('post-content-editor.css', false)
            ->assertDontSee('ckeditor5.js', false);

        $this->actingAs($admin, 'admin')->get(route('admin.blocks.create'))->assertOk()
            ->assertSee('vendor/ckeditor/4.11.4/ckeditor.js', false)
            ->assertSee(json_encode(route('admin.posts.ai-rewrite')), false)
            ->assertDontSee('post-content-editor.css', false);
    }

    public function test_ai_rewrite_sends_content_with_mode_and_returns_html(): void
    {
        Setting::set('anthropic_api_key', 'sk-test');
        Http::fake(['api.anthropic.com/*' => Http::response([
            'content' => [['type' => 'text', 'text' => "```html\n<p>Bản <strong>mới</strong></p>\n```"]],
            'stop_reason' => 'end_turn',
        ])]);

        $this->actingAs($this->admin(), 'admin')->postJson(route('admin.posts.ai-rewrite'), [
            'content' => '<p>Ban cu <img src="https://cdn.example.test/a.jpg"></p>',
            'mode' => 'proofread',
            'instruction' => 'giọng văn hào hùng',
            'fragment' => true,
        ])->assertOk()->assertExactJson(['content' => '<p>Bản <strong>mới</strong></p>']);

        Http::assertSent(function (HttpRequest $request) {
            $prompt = $request['messages'][0]['content'];

            return $request->hasHeader('x-api-key', 'sk-test')
                && str_contains($prompt, 'Chỉ sửa lỗi chính tả')
                && str_contains($prompt, 'giọng văn hào hùng')
                && str_contains($prompt, '<img src="https://cdn.example.test/a.jpg">')
                && str_contains($request['system'], 'Đây là một đoạn trích');
        });
    }

    public function test_ai_rewrite_rejects_truncated_answer_and_invalid_input(): void
    {
        Setting::set('anthropic_api_key', 'sk-test');
        Http::fake(['api.anthropic.com/*' => Http::response([
            'content' => [['type' => 'text', 'text' => '<p>Viết dở dang']],
            'stop_reason' => 'max_tokens',
        ])]);
        $admin = $this->admin();

        // AI hết max_tokens giữa chừng => không trả HTML cụt về để đè lên bài.
        $this->actingAs($admin, 'admin')->postJson(route('admin.posts.ai-rewrite'), [
            'content' => '<p>Bài dài</p>', 'mode' => 'expand',
        ])->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'AI chưa viết xong'));

        $this->actingAs($admin, 'admin')->postJson(route('admin.posts.ai-rewrite'), [
            'content' => '<p>x</p>', 'mode' => 'hack',
        ])->assertStatus(422)->assertJsonValidationErrors('mode');

        $this->actingAs($admin, 'admin')->postJson(route('admin.posts.ai-rewrite'), [
            'content' => '', 'mode' => 'improve',
        ])->assertStatus(422)->assertJsonPath('errors.content.0', 'Editor chưa có nội dung để soạn lại.');
    }

    public function test_invalid_key_error_says_where_the_key_comes_from(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response([
            'type' => 'error', 'error' => ['type' => 'authentication_error', 'message' => 'invalid x-api-key'],
        ], 401)]);
        $admin = $this->admin();

        // Key trong DB settings được ưu tiên hơn .env.
        config(['services.anthropic.api_key' => 'sk-env-key-ENV1']);
        Setting::set('anthropic_api_key', 'sk-db-key-DB22');
        $this->actingAs($admin, 'admin')->postJson(route('admin.posts.ai-rewrite'), ['content' => '<p>x</p>', 'mode' => 'improve'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Anthropic API lỗi: invalid x-api-key (key đang dùng lấy từ Cấu hình hệ thống › AI Claude, kết thúc bằng …DB22)');

        // Xuống dòng/dấu cách lẫn trong key (dán khi sửa tay DB) bị bỏ trước khi gửi.
        Setting::set('anthropic_api_key', "sk-db-\r\nkey -DB22\n");
        $this->actingAs($admin, 'admin')->postJson(route('admin.posts.ai-rewrite'), ['content' => '<p>x</p>', 'mode' => 'improve'])
            ->assertStatus(422);
        Http::assertSent(fn (HttpRequest $request) => $request->header('x-api-key') === ['sk-db-key-DB22']);

        // Settings trống => dùng key trong .env.
        Setting::set('anthropic_api_key', '');
        $this->actingAs($admin, 'admin')->postJson(route('admin.posts.ai-rewrite'), ['content' => '<p>x</p>', 'mode' => 'improve'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Anthropic API lỗi: invalid x-api-key (key đang dùng lấy từ ANTHROPIC_API_KEY trong .env, kết thúc bằng …ENV1)');
    }

    public function test_upload_image_returns_ckeditor4_json(): void
    {
        $this->mock(CdnService::class)->shouldReceive('upload')->once()
            ->andReturn('https://cdn.example.test/uploads/2026/10/anh.jpg');
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.posts.upload-image'), ['upload' => UploadedFile::fake()->image('anh.jpg')], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertExactJson(['uploaded' => 1, 'fileName' => 'anh.jpg', 'url' => 'https://cdn.example.test/uploads/2026/10/anh.jpg']);

        // Lỗi trả HTTP 200 + error.message thì CKEditor mới hiện đúng thông báo.
        $this->actingAs($admin, 'admin')
            ->post(route('admin.posts.upload-image'), ['upload' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJson(['uploaded' => 0, 'error' => ['message' => 'File tải lên không phải ảnh.']]);
    }
}
