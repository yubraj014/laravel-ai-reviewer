<?php

declare(strict_types=1);

namespace LaravelAiReviewer\Review;

final class FindingParser
{
    public function parse(string $raw, string $file): ParseResult
    {
        $data = $this->decode($raw);

        if ($data === null || ! isset($data['findings']) || ! is_array($data['findings'])) {
            return new ParseResult([], 0, 'Model did not return valid JSON with a "findings" array');
        }

        $findings = [];
        $dropped = 0;

        foreach ($data['findings'] as $item) {
            $title = is_array($item) ? trim((string) ($item['title'] ?? '')) : '';
            $explanation = is_array($item) ? trim((string) ($item['explanation'] ?? '')) : '';

            if ($title === '' || $explanation === '') {
                $dropped++;
                continue;
            }

            $severity = strtolower(trim((string) ($item['severity'] ?? '')));
            if (! isset(Finding::SEVERITIES[$severity])) {
                $severity = 'medium';
            }

            $line = isset($item['line']) && is_numeric($item['line']) && (int) $item['line'] >= 1
                ? (int) $item['line']
                : null;

            $findings[] = new Finding(
                $file, // always the file we asked about, never a path the model invented
                $line,
                $severity,
                trim((string) ($item['category'] ?? 'general')) ?: 'general',
                $title,
                $explanation,
                trim((string) ($item['suggestion'] ?? '')),
            );
        }

        return new ParseResult($findings, $dropped);
    }

    /** @return array<string,mixed>|null */
    private function decode(string $raw): ?array
    {
        $text = trim($raw);

        if (preg_match('/^\x60{3}(?:json)?\s*(.*?)\s*\x60{3}$/s', $text, $m)) {
            $text = $m[1];
        }

        $data = json_decode($text, true);
        if (is_array($data)) {
            return $data;
        }

        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start !== false && $end !== false && $end > $start) {
            $data = json_decode(substr($text, $start, $end - $start + 1), true);

            return is_array($data) ? $data : null;
        }

        return null;
    }
}
