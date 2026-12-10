<?php

declare(strict_types=1);

namespace LaravelAiReviewer\Tests;

use LaravelAiReviewer\Output\ConsoleReporter;
use LaravelAiReviewer\Review\Finding;
use LaravelAiReviewer\Review\ReviewResult;
use PHPUnit\Framework\TestCase;

final class ConsoleReporterTest extends TestCase
{
    public function test_text_report_lists_findings_with_location(): void
    {
        $result = new ReviewResult([new Finding('a.php', 5, 'high', 'sqli', 'Bad', 'Because.', 'Fix it')], [], [], 1);

        $text = (new ConsoleReporter())->render($result);

        $this->assertStringContainsString('HIGH  a.php:5  [sqli]', $text);
        $this->assertStringContainsString('Fix: Fix it', $text);
    }

    public function test_json_report_round_trips(): void
    {
        $result = new ReviewResult([new Finding('a.php', null, 'low', 'x', 'T', 'E')], ['logo.png'], [], 1);

        $data = json_decode((new ConsoleReporter())->renderJson($result), true);

        $this->assertSame(1, $data['filesReviewed']);
        $this->assertNull($data['findings'][0]['line']);
        $this->assertSame(['logo.png'], $data['skipped']);
    }
}
