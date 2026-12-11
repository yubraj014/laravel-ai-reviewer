<?php

declare(strict_types=1);

namespace LaravelAiReviewer\Tests;

use LaravelAiReviewer\GitHub\ReviewPoster;
use PHPUnit\Framework\TestCase;

final class ReviewPosterTest extends TestCase
{
    /** @return array<string,mixed> */
    private function sampleResult(): array
    {
        return ['findings' => [
            ['file' => 'a.php', 'line' => 5, 'severity' => 'high', 'category' => 'sqli', 'title' => 'Bad', 'explanation' => 'Because.', 'suggestion' => 'Fix'],
            ['file' => 'a.php', 'line' => null, 'severity' => 'low', 'category' => 'x', 'title' => 'General', 'explanation' => 'No line.', 'suggestion' => ''],
        ], 'errors' => []];
    }

    public function test_findings_with_a_line_become_inline_comments(): void
    {
        $payload = (new ReviewPoster('me/repo', 1, 'token'))->buildPayload($this->sampleResult());

        $this->assertCount(1, $payload['comments']);
        $this->assertSame('a.php', $payload['comments'][0]['path']);
        $this->assertSame(5, $payload['comments'][0]['line']);
        $this->assertSame('RIGHT', $payload['comments'][0]['side']);
    }

    public function test_findings_without_a_line_go_into_the_summary(): void
    {
        $payload = (new ReviewPoster('me/repo', 1, 'token'))->buildPayload($this->sampleResult());

        $this->assertStringContainsString('General', $payload['body']);
        $this->assertStringContainsString('Found 1 high, 1 low', $payload['body']);
    }

    public function test_inline_can_be_turned_off(): void
    {
        $payload = (new ReviewPoster('me/repo', 1, 'token'))->buildPayload($this->sampleResult(), false);

        $this->assertCount(0, $payload['comments']);
        $this->assertStringContainsString('Bad', $payload['body']);
    }
}