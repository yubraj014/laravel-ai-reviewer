<?php

declare(strict_types=1);

namespace LaravelAiReviewer\Output;

use LaravelAiReviewer\Review\ReviewResult;

final class ConsoleReporter
{
    private const COLORS = ['critical' => '1;31', 'high' => '31', 'medium' => '33', 'low' => '36', 'info' => '37'];

    public function __construct(private readonly bool $color = false)
    {
    }

    public function render(ReviewResult $result): string
    {
        $out = [];
        $out[] = sprintf(
            '%d file(s) reviewed, %d finding(s)%s',
            $result->filesReviewed,
            count($result->findings),
            $result->skipped ? sprintf(', %d skipped', count($result->skipped)) : '',
        );
        $out[] = '';

        foreach ($result->findings as $f) {
            $where = $f->line !== null ? "{$f->file}:{$f->line}" : $f->file;
            $out[] = sprintf('%s  %s  [%s]', $this->paint(strtoupper($f->severity), $f->severity), $where, $f->category);
            $out[] = '  ' . $f->title;
            $out[] = '  Why: ' . $f->explanation;
            if ($f->suggestion !== '') {
                $out[] = '  Fix: ' . $f->suggestion;
            }
            $out[] = '';
        }

        foreach ($result->errors as $error) {
            $out[] = $this->paint('ERROR', 'critical') . '  ' . $error;
        }

        return rtrim(implode("\n", $out)) . "\n";
    }

    public function renderJson(ReviewResult $result): string
    {
        return json_encode([
            'filesReviewed' => $result->filesReviewed,
            'findings' => array_map(fn ($f) => $f->toArray(), $result->findings),
            'skipped' => $result->skipped,
            'errors' => $result->errors,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
    }

    private function paint(string $text, string $severity): string
    {
        return $this->color ? "\033[" . (self::COLORS[$severity] ?? '0') . "m{$text}\033[0m" : $text;
    }
}
