<?php

declare(strict_types=1);

namespace LaravelAiReviewer\Llm;

final class FakeClient implements LlmClient
{
    /** @param \Closure(string,string):string $responder */
    public function __construct(private \Closure $responder)
    {
    }

    public function complete(string $system, string $user): string
    {
        return ($this->responder)($system, $user);
    }
}
