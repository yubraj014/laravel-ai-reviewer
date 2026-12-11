<?php

declare(strict_types=1);

namespace LaravelAiReviewer\Tests;

use LaravelAiReviewer\Context\ToolContext;
use PHPUnit\Framework\TestCase;

final class ToolContextTest extends TestCase
{
    public function test_phpstan_paths_become_relative(): void
    {
        $json = '{"files":{"/work/app/A.php":{"errors":1,"messages":[{"message":"Undefined variable: $x","line":7}]}}}';
        $ctx = new ToolContext();
        $ctx->addPhpstan($json, '/work');

        $this->assertSame(['PHPStan line 7: Undefined variable: $x'], $ctx->forFile('app/A.php'));
        $this->assertSame([], $ctx->forFile('app/B.php'));
    }

    public function test_semgrep_results_are_grouped_by_file(): void
    {
        $json = '{"results":[{"path":"app/A.php","check_id":"php.lang.sqli","start":{"line":3},"extra":{"message":"Tainted SQL"}}]}';
        $ctx = new ToolContext();
        $ctx->addSemgrep($json);

        $this->assertSame(['Semgrep line 3 (php.lang.sqli): Tainted SQL'], $ctx->forFile('app/A.php'));
    }

    public function test_garbage_input_is_ignored(): void
    {
        $ctx = new ToolContext();
        $ctx->addPhpstan('not json at all', '/work');

        $this->assertSame([], $ctx->forFile('app/A.php'));
    }
    public function test_phpstan_path_prefix_is_prepended(): void
    {
        $json = '{"files":{"/var/www/html/app/A.php":{"errors":1,"messages":[{"message":"Undefined method","line":9}]}}}';
        $ctx = new ToolContext();
        $ctx->addPhpstan($json, '/var/www/html', 'src/');

        $this->assertSame(['PHPStan line 9: Undefined method'], $ctx->forFile('src/app/A.php'));
        $this->assertSame([], $ctx->forFile('app/A.php'));
    }
}
