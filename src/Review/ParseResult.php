<?php

declare(strict_types=1);

namespace LaravelAiReviewer\Review;

final class ParseResult
{
    /** @param list<Finding> $findings */
    public function __construct(
        public readonly array $findings,
        public readonly int $dropped = 0,
        public readonly ?string $error = null,
    ) {
    }
}
