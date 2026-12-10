<?php

declare(strict_types=1);

namespace LaravelAiReviewer\Tests;

use LaravelAiReviewer\Llm\FakeClient;
use PHPUnit\Framework\TestCase;

final class FakeClientTest extends TestCase
{
    public function test_returns_what_the_responder_returns(): void
    {
        $client = new FakeClient(fn (string $system, string $user) => "{$system}|{$user}");

        $this->assertSame('sys|usr', $client->complete('sys', 'usr'));
    }
}
