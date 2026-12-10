<?php

declare(strict_types=1);

namespace LaravelAiReviewer\Llm;

interface LlmClient
{
    /** @throws LlmException */
    public function complete(string $system, string $user): string;
}
