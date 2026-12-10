<?php

declare(strict_types=1);

namespace LaravelAiReviewer\Tests;

use LaravelAiReviewer\Diff\DiffFile;
use LaravelAiReviewer\Llm\FakeClient;
use LaravelAiReviewer\Llm\LlmException;
use LaravelAiReviewer\Prompt\PromptBuilder;
use LaravelAiReviewer\Review\Reviewer;
use PHPUnit\Framework\TestCase;

final class ReviewerTest extends TestCase
{
    private function file(string $path = 'app/A.php'): DiffFile
    {
        return new DiffFile($path, [
            ['type' => ' ', 'new' => 1, 'text' => '<?php'],
            ['type' => '+', 'new' => 2, 'text' => '$x = 1;'],
        ]);
    }

    private function reviewer(\Closure $responder): Reviewer
    {
        return new Reviewer(new FakeClient($responder), new PromptBuilder('rules'));
    }

    public function test_line_not_in_diff_is_unanchored(): void
    {
        $json = '{"findings":[{"line":99,"severity":"high","title":"T","explanation":"E"},{"line":2,"severity":"low","title":"U","explanation":"E"}]}';
        $result = $this->reviewer(fn () => $json)->review([$this->file()]);

        $this->assertNull($result->findings[0]->line);   // high severity sorts first; line 99 is not an added line
        $this->assertSame(2, $result->findings[1]->line);
    }

    public function test_non_reviewable_files_are_skipped(): void
    {
        $result = $this->reviewer(fn () => '{"findings":[]}')->review([$this->file('logo.png')]);

        $this->assertSame(['logo.png'], $result->skipped);
        $this->assertSame(0, $result->filesReviewed);
    }

    public function test_llm_failure_is_recorded_and_review_continues(): void
    {
        $calls = 0;
        $reviewer = $this->reviewer(function () use (&$calls) {
            if (++$calls === 1) {
                throw new LlmException('HTTP 429');
            }

            return '{"findings":[{"line":2,"title":"T","explanation":"E"}]}';
        });

        $result = $reviewer->review([$this->file('app/A.php'), $this->file('app/B.php')]);

        $this->assertCount(1, $result->errors);
        $this->assertCount(1, $result->findings);
        $this->assertSame('app/B.php', $result->findings[0]->file);
    }
}
