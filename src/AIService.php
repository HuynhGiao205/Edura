
<?php

class AIService
{
    private string $apiKey;
    private string $endpoint;
    private string $model;

    public function __construct()
    {
        // ==========================================
        // 1. ĐỌC FILE .ENV
        // ==========================================

        $envPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';

        if (file_exists($envPath) && is_readable($envPath)) {

            $lines = file(
                $envPath,
                FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES
            );

            foreach ($lines as $line) {

                $line = trim($line);

                if (
                    $line === '' ||
                    str_starts_with($line, '#') ||
                    !str_contains($line, '=')
                ) {
                    continue;
                }

                [$key, $value] = explode('=', $line, 2);

                $key = trim($key);
                $value = trim($value);

                // Bỏ dấu nháy bao quanh giá trị.
                if (strlen($value) >= 2) {

                    $first = $value[0];
                    $last = $value[strlen($value) - 1];

                    if (
                        ($first === '"' && $last === '"') ||
                        ($first === "'" && $last === "'")
                    ) {
                        $value = substr($value, 1, -1);
                    }
                }

                if (
                    $key !== '' &&
                    getenv($key) === false &&
                    !array_key_exists($key, $_ENV)
                ) {
                    $_ENV[$key] = $value;
                }
            }
        }

        // ==========================================
        // 2. ĐỌC CẤU HÌNH AI
        // ==========================================

        $this->apiKey = trim(
            (string)(
                getenv('LLM_API_KEY')
                ?: ($_ENV['LLM_API_KEY'] ?? '')
            )
        );

        $this->endpoint = trim(
            (string)(
                getenv('LLM_ENDPOINT')
                ?: ($_ENV['LLM_ENDPOINT'] ?? '')
            )
        );

        $this->model = trim(
            (string)(
                getenv('LLM_MODEL')
                ?: ($_ENV['LLM_MODEL'] ?? '')
            )
        );

        // Cấu hình mặc định cho Groq.
        if ($this->endpoint === '') {
            $this->endpoint =
                'https://api.groq.com/openai/v1/chat/completions';
        }

        if ($this->model === '') {
            $this->model = 'openai/gpt-oss-120b';
        }

        if ($this->apiKey === '') {
            throw new RuntimeException(
                'Chưa cấu hình LLM_API_KEY trong file .env.'
            );
        }

        if (!function_exists('curl_init')) {
            throw new RuntimeException(
                'PHP chưa bật extension cURL.'
            );
        }
    }

    // ==========================================
    // 3. HÀM GỌI AI
    // ==========================================

    public function chat(
        string $systemPrompt,
        string $userPrompt,
        float $temperature = 0.2,
        bool $isJson = true
    ): array|string {

        // ==========================================
        // 3.1. TẠO PAYLOAD
        // ==========================================

        $messages = [
            [
                'role' => 'system',
                'content' => $systemPrompt
            ],
            [
                'role' => 'user',
                'content' => $userPrompt
            ]
        ];

        if ($isJson) {

            $messages[0]['content'] .=
                "\nHãy trả về kết quả dưới định dạng JSON hợp lệ.";

        }

        $payload = [
            'model' => $this->model,
            'messages' => $messages,
            'temperature' => max(0, min(2, $temperature))
        ];

        // Bắt buộc JSON khi thực hiện đánh giá.
        if ($isJson) {
            $payload['response_format'] = [
                'type' => 'json_object'
            ];
        }

        // ==========================================
        // 3.2. MÃ HÓA JSON
        // ==========================================

        $jsonPayload = json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES |
            JSON_INVALID_UTF8_SUBSTITUTE
        );

        if ($jsonPayload === false) {
            throw new RuntimeException(
                'Không thể mã hóa dữ liệu gửi đến AI: ' .
                json_last_error_msg()
            );
        }

        // ==========================================
        // 3.3. GỬI REQUEST ĐẾN GROQ
        // ==========================================

        $ch = curl_init($this->endpoint);

        if ($ch === false) {
            throw new RuntimeException(
                'Không thể khởi tạo kết nối cURL.'
            );
        }

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $jsonPayload,

            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Bearer ' . $this->apiKey
            ],

            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 90,

            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2
        ];

        if (!curl_setopt_array($ch, $options)) {
            throw new RuntimeException(
                'Không thể thiết lập cấu hình kết nối AI.'
            );
        }

        $raw = curl_exec($ch);

        $httpCode = curl_getinfo(
            $ch,
            CURLINFO_HTTP_CODE
        );

        $curlError = curl_error($ch);

        // PHP 8 tự giải phóng CurlHandle khi không còn tham chiếu.

        // ==========================================
        // 3.4. KIỂM TRA LỖI KẾT NỐI
        // ==========================================

        if ($raw === false) {

            throw new RuntimeException(
                'Lỗi kết nối AI (cURL): ' . $curlError
            );
        }

        // ==========================================
        // 3.5. KIỂM TRA HTTP STATUS
        // ==========================================

        if ($httpCode < 200 || $httpCode >= 300) {

            $errorData = json_decode($raw, true);

            $errorMessage =
                $errorData['error']['message']
                ?? $errorData['message']
                ?? 'Không xác định được nguyên nhân.';

            throw new RuntimeException(
                "Lỗi API AI (HTTP {$httpCode}): {$errorMessage}"
            );
        }

        // ==========================================
        // 3.6. GIẢI MÃ PHẢN HỒI API
        // ==========================================

        $decoded = json_decode($raw, true);

        if (
            json_last_error() !== JSON_ERROR_NONE ||
            !is_array($decoded)
        ) {
            throw new RuntimeException(
                'Phản hồi API AI không phải JSON hợp lệ: ' .
                json_last_error_msg()
            );
        }

        if (
            !isset($decoded['choices'][0]['message']['content'])
        ) {
            throw new RuntimeException(
                'API AI không trả về nội dung phản hồi hợp lệ.'
            );
        }

        $content = $decoded['choices'][0]['message']['content'];

        if (!is_string($content)) {
            throw new RuntimeException(
                'Nội dung phản hồi AI không đúng định dạng văn bản.'
            );
        }

        $content = trim($content);

        // ==========================================
        // 3.7. TRẢ VỀ JSON KHI CHẤM ĐIỂM
        // ==========================================

        if ($isJson) {

            // Loại bỏ Markdown code fence nếu có.
            $content = preg_replace(
                '/^```(?:json)?\s*/i',
                '',
                $content
            );

            $content = preg_replace(
                '/\s*```$/',
                '',
                $content
            );

            $content = trim($content);

            $result = json_decode($content, true);

            if (
                json_last_error() !== JSON_ERROR_NONE ||
                !is_array($result)
            ) {
                throw new RuntimeException(
                    'AI không trả về JSON hợp lệ: ' .
                    json_last_error_msg()
                );
            }

            return $result;
        }

        // ==========================================
        // 3.8. TRẢ VỀ VĂN BẢN KHI CHAT
        // ==========================================

        return $content;
    }
}
