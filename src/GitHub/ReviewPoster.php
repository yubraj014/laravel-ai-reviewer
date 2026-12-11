<?php

declare(strict_types=1);

namespace LaravelAiReviewer\GitHub;

final class ReviewPoster
{
    public function __construct(
        private readonly string $repo,
        private readonly int $pullNumber,
        private readonly string $token,
    ) {
    }

    /**
     * @param array{findings:list<array<string,mixed>>,errors?:list<string>} $result
     * @return array<string,mixed>
     */
    public function buildPayload(array $result, bool $inline = true): array
    {
        $comments = [];
        $general = [];

        foreach ($result['findings'] as $f) {
            if ($inline && $f['line'] !== null) {
                $comments[] = ['path' => $f['file'], 'line' => $f['line'], 'side' => 'RIGHT', 'body' => $this->comment($f)];
            } else {
                $general[] = $f;
            }
        }

        return ['event' => 'COMMENT', 'body' => $this->summary($result, $general), 'comments' => $comments];
    }

    /** @param array<string,mixed> $payload */
    public function post(array $payload): void
    {
        [$status, $body] = $this->request($payload);

        if ($status === 422 && $payload['comments'] !== []) {
            throw new \RuntimeException('inline-rejected');
        }

        if ($status < 200 || $status >= 300) {
            throw new \RuntimeException("GitHub API returned HTTP {$status}: " . substr($body, 0, 300));
        }
    }

    /** @param array<string,mixed> $f */
    private function comment(array $f): string
    {
        $out = sprintf("**%s** `%s`: %s\n\n%s", strtoupper((string) $f['severity']), $f['category'], $f['title'], $f['explanation']);
        if ($f['suggestion'] !== '') {
            $out .= "\n\n**Suggested fix:** " . $f['suggestion'];
        }

        return $out;
    }

    /**
     * @param array{findings:list<array<string,mixed>>,errors?:list<string>} $result
     * @param list<array<string,mixed>> $general
     */
    private function summary(array $result, array $general): string
    {
        $counts = [];
        foreach ($result['findings'] as $f) {
            $counts[$f['severity']] = ($counts[$f['severity']] ?? 0) + 1;
        }

        $parts = [];
        foreach (['critical', 'high', 'medium', 'low', 'info'] as $level) {
            if (isset($counts[$level])) {
                $parts[] = "{$counts[$level]} {$level}";
            }
        }

        $out = "<!-- laravel-ai-reviewer -->\n## AI review\n\n";
        $out .= $parts ? 'Found ' . implode(', ', $parts) . ".\n" : "No issues found.\n";

        foreach ($general as $f) {
            $where = $f['line'] !== null ? "{$f['file']}:{$f['line']}" : $f['file'];
            $out .= "\n- **" . strtoupper((string) $f['severity']) . "** `{$where}`: {$f['title']}. {$f['explanation']}";
        }

        foreach ($result['errors'] ?? [] as $error) {
            $out .= "\n\n> Could not review: {$error}";
        }

        return $out . "\n\n_AI-generated review. Verify before acting._";
    }

    /** @return array{0:int,1:string} */
    private function request(array $payload): array
    {
        $ch = curl_init("https://api.github.com/repos/{$this->repo}/pulls/{$this->pullNumber}/reviews");
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->token,
                'Accept: application/vnd.github+json',
                'X-GitHub-Api-Version: 2022-11-28',
                'User-Agent: laravel-ai-reviewer',
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 60,
        ]);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        return [$status, is_string($body) ? $body : ''];
    }
}
