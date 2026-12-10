<?php

declare(strict_types=1);

namespace LaravelAiReviewer\Tests;

use LaravelAiReviewer\Review\FindingParser;
use PHPUnit\Framework\TestCase;

final class FindingParserTest extends TestCase
{
    public function test_parses_valid_json(): void
    {
        $raw = '{"findings":[{"line":12,"severity":"HIGH","category":"sqli","title":"SQL injection","explanation":"Concatenated input.","suggestion":"Use bindings."}]}';
        $result = (new FindingParser())->parse($raw, 'a.php');

        $this->assertNull($result->error);
        $this->assertCount(1, $result->findings);
        $this->assertSame('high', $result->findings[0]->severity);
        $this->assertSame(12, $result->findings[0]->line);
        $this->assertSame('a.php', $result->findings[0]->file);
    }

    public function test_strips_markdown_fences_and_surrounding_prose(): void
    {
        $json = '{"findings":[{"line":1,"severity":"low","title":"T","explanation":"E"}]}';
        $fence = "\x60\x60\x60";

        $this->assertCount(1, (new FindingParser())->parse("{$fence}json\n{$json}\n{$fence}", 'a.php')->findings);
        $this->assertCount(1, (new FindingParser())->parse("Here you go: {$json} Hope it helps", 'a.php')->findings);
    }

    public function test_model_cannot_choose_the_file(): void
    {
        $raw = '{"findings":[{"file":"../../etc/passwd","line":1,"title":"T","explanation":"E"}]}';

        $this->assertSame('a.php', (new FindingParser())->parse($raw, 'a.php')->findings[0]->file);
    }

    public function test_unknown_severity_and_bad_line_are_normalised(): void
    {
        $raw = '{"findings":[{"line":"abc","severity":"apocalyptic","title":"T","explanation":"E"}]}';
        $finding = (new FindingParser())->parse($raw, 'a.php')->findings[0];

        $this->assertSame('medium', $finding->severity);
        $this->assertNull($finding->line);
    }

    public function test_drops_incomplete_findings(): void
    {
        $raw = '{"findings":[{"line":1,"title":"No explanation"},{"explanation":"No title"}]}';
        $result = (new FindingParser())->parse($raw, 'a.php');

        $this->assertCount(0, $result->findings);
        $this->assertSame(2, $result->dropped);
    }

    public function test_invalid_output_reports_error(): void
    {
        $this->assertNotNull((new FindingParser())->parse('I found no problems!', 'a.php')->error);
    }
}
