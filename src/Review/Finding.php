<?php

declare(strict_types=1);

namespace LaravelAiReviewer\Review;

final class Finding
{
    public const SEVERITIES = ['info' => 0, 'low' => 1, 'medium' => 2, 'high' => 3, 'critical' => 4];

    public function __construct(
        public readonly string $file,
        public readonly ?int $line,
        public readonly string $severity,
        public readonly string $category,
        public readonly string $title,
        public readonly string $explanation,
        public readonly string $suggestion = '',
    ) {
    }

    public function rank(): int
    {
        return self::SEVERITIES[$this->severity] ?? 0;
    }

    public function withLine(?int $line): self
    {
        return new self($this->file, $line, $this->severity, $this->category, $this->title, $this->explanation, $this->suggestion);
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'file' => $this->file,
            'line' => $this->line,
            'severity' => $this->severity,
            'category' => $this->category,
            'title' => $this->title,
            'explanation' => $this->explanation,
            'suggestion' => $this->suggestion,
        ];
    }
}
