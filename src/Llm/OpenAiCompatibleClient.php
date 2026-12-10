<?php

declare(strict_types=1);

namespace LaravelAiReviewer\Llm;

final class OpenAiCompatibleClient implements LlmClient
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly string $model,
        private readonly ?string $apiKey = null,
        private readonly bool $jsonMode = true,
        private readonly int $maxRetries = 3,
        private readonly int $retryBaseMs = 1000,
        private readonly int $timeoutSeconds = 120,
    ) {
    }

    public function complete(string $system, string $user): string
    {
        $payload = [
            'model' => $this->model,
            'temperature' => 0,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
        ];

        if ($this->jsonMode) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        for ($attempt = 0; ; $attempt++) {
            [$status, $body, $error] = $this->post($payload);

            if ($error === null && $status >= 200 && $status < 300) {
                $data = json_decode($body, true);
                $content = is_array($data) ? ($data['choices'][0]['message']['content'] ?? null) : null;

                if (! is_string($content)) {
                    throw new LlmException('Unexpected response shape: ' . substr($body, 0, 300));
                }

                return $content;
            }

            $retryable = $error !== null || $status === 429 || $status >= 500;

            if ($retryable && $attempt < $this->maxRetries) {
                fwrite(STDERR, sprintf("[llm] attempt %d failed (%s), retrying...\n", $attempt + 1, $error ?? "HTTP {$status}"));
                usleep($this->retryBaseMs * (2 ** $attempt) * 1000);
                continue;
            }

            throw new LlmException($error ?? sprintf('HTTP %d: %s', $status, substr($body, 0, 300)));
        }
    }

    /** @return array{0:int,1:string,2:?string} status, body, transport error */
    private function post(array $payload): array
    {
        $headers = ['Content-Type: application/json'];
        if ($this->apiKey !== null && $this->apiKey !== '') {
            $headers[] = 'Authorization: Bearer ' . $this->apiKey;
        }

        $ch = curl_init(rtrim($this->baseUrl, '/') . '/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
        ]);

        $body = curl_exec($ch);
        $error = $body === false ? curl_error($ch) : null;
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        return [$status, is_string($body) ? $body : '', $error];
    }
}
