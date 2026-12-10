<?php

declare(strict_types=1);

namespace LaravelAiReviewer\Diff;

final class DiffFile
{
    /** @param list<array{type:string,new:?int,text:string}> $lines */
    public function __construct(
        public readonly string $path,
        public readonly array $lines,
        public readonly bool $deleted = false,
    ) {
    }

    /** @return list<int> */
    public function addedLineNumbers(): array
    {
        $numbers = [];
        foreach ($this->lines as $line) {
            if ($line['type'] === '+' && $line['new'] !== null) {
                $numbers[] = $line['new'];
            }
        }

        return $numbers;
    }

    public function hasAdditions(): bool
    {
        return $this->addedLineNumbers() !== [];
    }

    public function isReviewable(): bool
    {
        if ($this->deleted || ! $this->hasAdditions()) {
            return false;
        }

        if (str_starts_with($this->path, 'vendor/')) {
            return false;
        }

        return (bool) preg_match('/(\.php|composer\.json|\.env\.example|\.env)$/', $this->path);
    }

    /** Diff text with new-file line numbers so the model can cite exact lines. */
    public function annotated(): string
    {
        $rows = [];
        foreach ($this->lines as $line) {
            $number = $line['new'] === null ? '' : (string) $line['new'];
            $rows[] = sprintf('%5s %s %s', $number, $line['type'], $line['text']);
        }

        return implode("\n", $rows);
    }
}
