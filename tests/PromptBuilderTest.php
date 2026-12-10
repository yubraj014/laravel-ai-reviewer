<?php

declare(strict_types=1);

namespace LaravelAiReviewer\Tests;

use LaravelAiReviewer\Diff\DiffFile;
use LaravelAiReviewer\Prompt\PromptBuilder;
use PHPUnit\Framework\TestCase;

final class PromptBuilderTest extends TestCase
{
    public function test_system_prompt_contains_rules_and_output_format(): void
    {
        $system = (new PromptBuilder('RULE-X'))->system();

        $this->assertStringContainsString('RULE-X', $system);
        $this->assertStringContainsString('"findings"', $system);
    }

    public function test_user_prompt_has_path_and_numbered_lines(): void
    {
        $file = new DiffFile('app/A.php', [['type' => '+', 'new' => 7, 'text' => '$x = 1;']]);

        $user = (new PromptBuilder('rules'))->user($file);

        $this->assertStringContainsString('File: app/A.php', $user);
        $this->assertStringContainsString('    7 + $x = 1;', $user);
    }

    public function test_missing_rules_file_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        PromptBuilder::fromFile('/no/such/file.md');
    }
}
