<?php

class AIService
{
    private string $apiKey;
    private string $endpoint;
    private string $model;

    public function __construct()
    {
        // 1. Đọc file .env
        $envPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
        if (file_exists($envPath) && is_readable($envPath)) {
            $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) continue;
                if (!str_contains($line, '=')) continue;

                [$key, $value] = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);

                // Bỏ dấu nháy
                if (strlen($value) >= 2) {
                    $first = $value[0];
                    $last = $value[strlen($value) - 1];
                    if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                        $value = substr($value, 1, -1);
                    }
                }

                if ($key !== '' && getenv($key) === false && !array_key_exists($key, $_ENV)) {
                    $_ENV[$key] = $value;
                }
            }
        }

        // 2. Đọc cấu hình
        $this->apiKey = trim((string) (getenv('LLM_API_KEY') ?: ($_ENV['LLM_API_KEY'] ?? '')));
        $this->endpoint = trim((string) (getenv('LLM_ENDPOINT') ?: ($_ENV['LLM_ENDPOINT'] ?? '')));
        $this->model = trim((string) (getenv('LLM_MODEL') ?: ($_ENV['LLM_MODEL'] ?? '')));

        // Mặc định cho Groq
        if ($this->endpoint === '') $this->endpoint = 'https://api.groq.com/openai/v1/chat/completions';
        if ($this->model === '') $this->model = 'llama-3.1-70b-versatile'; // Hoặc model bạn đang dùng

        if ($this->apiKey === '') throw new RuntimeException('Chưa cấu hình LLM_API_KEY trong file .env');
        if (!function_exists('curl_init')) throw new RuntimeException('PHP chưa bật extension cURL.');
    }

    // 3. Hàm gọi AI
    public function chat(string $systemPrompt, string $userPrompt, float $temperature = 0.2, bool $isJson = true): array|string 
    {
        $payload = [
            'model' => $this->model,
            'messages' => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user',   'content' => $userPrompt],
            ],
            'temperature' => $temperature,
        ];

        // Nếu là chấm điểm (isJson = true), ép trả về JSON
        if ($isJson) {
            // Groq yêu cầu phải có chữ "json" trong prompt
            $payload['messages'][0]['content'] .= "\nHãy trả về kết quả dưới định dạng JSON.";
            $payload['response_format'] = ['type' => 'json_object'];
        }

        $ch = curl_init($this->endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Bearer ' . $this->apiKey,
            ],
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 90,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2
        ]);

        $raw = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        
        // Đã xóa curl_close($ch); vì PHP 8.5 không cần và gây lỗi Deprecated

        if ($raw === false) {
            throw new RuntimeException("Lỗi kết nối AI (cURL): {$curlError}");
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            $errorData = json_decode($raw, true);
            $errorMessage = $errorData['error']['message'] ?? $raw;
            throw new RuntimeException("Lỗi API AI (HTTP {$httpCode}): {$errorMessage}");
        }

        $decoded = json_decode($raw, true);
        if (!$decoded || !isset($decoded['choices'][0]['message']['content'])) {
            throw new RuntimeException("Dữ liệu AI trả về bị lỗi: " . $raw);
        }

        $content = $decoded['choices'][0]['message']['content'];

        // Nếu là chấm điểm, giải mã JSON
        if ($isJson) {
            $content = preg_replace('/^```json\s*|\s*```$/m', '', $content);
            $content = trim($content);
            $result = json_decode($content, true);
            if (!$result) throw new RuntimeException("AI không trả về JSON hợp lệ: " . $content);
            return $result;
        }

        // Nếu là chat, trả về text
        return $content;
    }
}