<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Setting;

/**
 * Gọi Anthropic (Claude) API — dùng cho tính năng "AI hỗ trợ viết bài"
 * (gợi ý nội dung mới + soạn lại nội dung đang có trong editor) của admin.
 *
 * Cấu hình trong config/services.php (đọc từ .env):
 *  - anthropic.api_key : API key (bắt buộc)
 *  - anthropic.model   : model id, mặc định claude-sonnet-4-5
 *  - anthropic.verbose : true => log đầy đủ request/response để debug
 */
class AnthropicService
{
    private const API_URL = 'https://api.anthropic.com/v1/messages';
    private const API_VERSION = '2023-06-01';

    /**
     * Các kiểu "AI soạn lại" hiển thị trong hộp thoại của editor: key => [nhãn, yêu cầu gửi cho AI].
     */
    public const REWRITE_MODES = [
        'improve' => [
            'label' => 'Viết lại mượt mà, hấp dẫn hơn',
            'prompt' => 'Viết lại cho mượt mà, hấp dẫn và chuyên nghiệp hơn; giữ nguyên ý chính và độ dài tương đương.',
        ],
        'proofread' => [
            'label' => 'Chỉ sửa chính tả, ngữ pháp',
            'prompt' => 'Chỉ sửa lỗi chính tả, ngữ pháp, dấu câu và từ dùng sai. Giữ nguyên câu chữ, giọng văn và bố cục; không viết lại câu đúng.',
        ],
        'shorten' => [
            'label' => 'Rút gọn, súc tích hơn',
            'prompt' => 'Rút gọn cho súc tích (còn khoảng 50-70% độ dài), bỏ ý lặp và câu thừa nhưng giữ đủ thông tin quan trọng.',
        ],
        'expand' => [
            'label' => 'Viết dài, chi tiết hơn',
            'prompt' => 'Viết chi tiết, phong phú hơn (dài khoảng 1,5 lần) bằng cách diễn giải rõ các ý đã có.',
        ],
        'restructure' => [
            'label' => 'Trình bày lại bố cục cho dễ đọc',
            'prompt' => 'Trình bày lại cho dễ đọc: chia đoạn hợp lý, thêm tiêu đề phụ (<h2>/<h3>) nếu bài đủ dài, '
                . 'chuyển các ý liệt kê thành danh sách <ul>/<ol>; giữ nguyên câu chữ nhiều nhất có thể.',
        ],
    ];

    /**
     * Sinh nội dung bài viết từ chủ đề admin nhập.
     *
     * @param string $topic chủ đề / tiêu đề bài viết
     * @return string nội dung HTML do Claude sinh ra
     * @throws \RuntimeException khi thiếu API key hoặc API trả lỗi
     */
    public function generateContent(string $topic): string
    {
        return $this->send([
            'max_tokens' => 2048,
            'messages' => [
                [
                    'role' => 'user',
                    'content' => "Viết một bài tin tức bằng tiếng Việt cho website game Võ Lâm Truyền Kỳ về chủ đề: \"{$topic}\".\n\n"
                        . 'Yêu cầu: trả về HTML thuần (chỉ dùng thẻ <h2>, <h3>, <p>, <ul>, <li>, <strong>), '
                        . 'không kèm markdown, không lời dẫn ngoài bài, độ dài 300-500 từ, giọng văn hấp dẫn game thủ.',
                ],
            ],
        ], 60);
    }

    /**
     * Soạn lại nội dung HTML đang có trong editor (toàn bài hoặc phần admin bôi đen).
     *
     * @param string      $html        HTML cần soạn lại
     * @param string      $mode        một key của REWRITE_MODES
     * @param string|null $instruction yêu cầu thêm admin tự gõ (tuỳ chọn)
     * @param bool        $fragment    true = chỉ là đoạn trích (phần bôi đen) sẽ được chèn lại đúng chỗ cũ
     * @return string HTML đã soạn lại
     * @throws \RuntimeException khi thiếu API key, API lỗi hoặc AI trả về chưa hết bài
     */
    public function rewriteContent(string $html, string $mode, ?string $instruction = null, bool $fragment = false): string
    {
        $task = self::REWRITE_MODES[$mode]['prompt'] ?? self::REWRITE_MODES['improve']['prompt'];

        $system = 'Bạn là biên tập viên nội dung tiếng Việt cho website game Võ Lâm Truyền Kỳ. '
            . "Nhiệm vụ: soạn lại đoạn HTML người dùng gửi theo yêu cầu.\n\n"
            . "Quy tắc bắt buộc:\n"
            . "- Chỉ trả về HTML đã soạn lại: không markdown, không bọc trong ```, không lời dẫn hay giải thích.\n"
            . "- Giữ nguyên mọi thẻ <img>, <iframe>, <video>, <table>, <figure> cùng thuộc tính (src, href, style, width...); "
            . "giữ nguyên href của liên kết, chỉ được sửa chữ hiển thị của liên kết.\n"
            . "- Giữ nguyên tên riêng, tên server/nhân vật/vật phẩm, con số, ngày giờ, mức thưởng, giá tiền. "
            . "Không bịa thêm thông tin, số liệu, sự kiện hay phần thưởng không có trong bản gốc.\n"
            . '- Viết bằng tiếng Việt có dấu, giọng văn gần gũi với game thủ.';

        if ($fragment) {
            $system .= "\n- Đây là một đoạn trích trong bài (bài dài được chia nhiều phần), kết quả sẽ thay đúng vào vị trí cũ: "
                . 'chỉ trả về phần đã soạn lại, không thêm mở bài, kết bài hay câu dẫn. Giữ nguyên loại thẻ bao ngoài '
                . '(đầu vào là các <li> thì trả về các <li>, là các <td> thì trả về các <td>); nếu đầu vào không có thẻ khối '
                . '(<p>, <h2>, <ul>...) thì không bọc thêm thẻ khối.';
        }

        $prompt = "Yêu cầu: {$task}";

        if ($instruction !== null && trim($instruction) !== '') {
            $prompt .= "\nYêu cầu thêm của người dùng: " . trim($instruction);
        }

        $prompt .= "\n\nHTML cần soạn lại:\n<noi_dung>\n{$html}\n</noi_dung>";

        return $this->send([
            'max_tokens' => 8192,
            'system' => $system,
            'messages' => [
                ['role' => 'user', 'content' => $prompt],
            ],
        ], 120);
    }

    /**
     * Gửi một request Messages API, trả về phần text (đã bỏ khung ```html nếu AI lỡ thêm).
     *
     * @throws \RuntimeException khi thiếu API key, không kết nối được, API lỗi hoặc trả về rỗng/chưa hết bài
     */
    private function send(array $payload, int $timeout): string
    {
        $keyFromSettings = (string) Setting::get('anthropic_api_key') !== '';
        $apiKey = $keyFromSettings ? Setting::get('anthropic_api_key') : config('services.anthropic.api_key');
        // Key không bao giờ có khoảng trắng: bỏ xuống dòng/dấu cách lẫn vào khi dán (sửa tay trong DB...).
        $apiKey = preg_replace('/\s+/', '', (string) $apiKey);

        if (empty($apiKey)) {
            throw new \RuntimeException('Chưa cấu hình Anthropic API Key trong DB settings (tab AI Claude).');
        }

        $payload = [
            'model' => Setting::get('anthropic_model') ?: config('services.anthropic.model', 'claude-sonnet-4-5'),
        ] + $payload;

        $this->logVerbose('Anthropic request', $payload);

        try {
            $response = Http::withHeaders([
                'x-api-key' => $apiKey,
                'anthropic-version' => self::API_VERSION,
            ])
                ->timeout($timeout)
                ->post(self::API_URL, $payload);
        } catch (ConnectionException $e) {
            throw new \RuntimeException('Không kết nối được Anthropic API: ' . $e->getMessage());
        }

        $this->logVerbose('Anthropic response', [
            'status' => $response->status(),
            'body' => $response->json(),
        ]);

        if ($response->failed()) {
            $message = $response->json('error.message') ?? 'HTTP ' . $response->status();

            // Sai key: nói rõ key đang lấy từ đâu (DB settings được ưu tiên hơn .env) + 4 ký tự cuối để đối chiếu.
            if ($response->status() === 401) {
                $message .= sprintf(
                    ' (key đang dùng lấy từ %s, kết thúc bằng …%s)',
                    $keyFromSettings ? 'Cấu hình hệ thống › AI Claude' : 'ANTHROPIC_API_KEY trong .env',
                    substr($apiKey, -4)
                );
            }

            throw new \RuntimeException('Anthropic API lỗi: ' . $message);
        }

        // Hết max_tokens giữa chừng => HTML bị cụt, đổ vào editor sẽ mất phần cuối bài.
        if ($response->json('stop_reason') === 'max_tokens') {
            throw new \RuntimeException('Nội dung quá dài, AI chưa viết xong. Hãy bôi đen từng phần rồi soạn lại từng phần.');
        }

        $content = $response->json('content.0.text');

        if (! is_string($content) || trim($content) === '') {
            throw new \RuntimeException('Anthropic API trả về nội dung rỗng.');
        }

        return trim(preg_replace('/^\s*```(?:html)?\s*\n?|\n?\s*```\s*$/i', '', $content));
    }

    /**
     * Log chi tiết khi bật anthropic.verbose. API key không bao giờ được log.
     */
    private function logVerbose(string $label, array $context): void
    {
        if (config('services.anthropic.verbose')) {
            Log::info($label, $context);
        }
    }
}
