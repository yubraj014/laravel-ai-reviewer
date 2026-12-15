<?php

declare(strict_types=1);

namespace LaravelAiReviewer\Tests;

use PHPUnit\Framework\TestCase;

final class GateTest extends TestCase
{
    public function test_this_must_fail(): void
    {
        $this->assertTrue(false);
    }
}
