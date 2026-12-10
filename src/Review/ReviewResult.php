<?php

declare(strict_types=1);

namespace LaravelAiReviewer\Review;

final class ReviewResult
{
    /**
     * @param list<Finding> $findings
     * @param list<string> $skipped files not reviewed (not reviewable)
     * @param list<string> $errors  per-file problems (LLM or parsing failures)
     */
    public function __construct(
        public readonly array $findings,
        public readonly array $skipped,
        public readonly array $errors,
        public readonly int $filesReviewed,
    ) {
    }

    public function highestRank(): int
    {
        $max = -1;
        foreach ($this->findings as $finding) {
            $max = max($max, $finding->rank());
        }

        return $max;
    }
}
