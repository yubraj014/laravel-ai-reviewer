<?php

declare(strict_types=1);

namespace LaravelAiReviewer\Tests;

use LaravelAiReviewer\Config;
use PHPUnit\Framework\TestCase;

final class ConfigTest extends TestCase
{
    public function test_reads_env_file_and_falls_back_to_default(): void
    {
        $dir = sys_get_temp_dir() . '/cfg_' . uniqid();
        mkdir($dir);
        file_put_contents($dir . '/.env', "# comment\nCFG_TEST_KEY=\"quoted value\"\nCFG_EMPTY=\n");

        $config = Config::load($dir);

        $this->assertSame('quoted value', $config->get('CFG_TEST_KEY'));
        $this->assertSame('', $config->get('CFG_EMPTY', 'ignored-default'));
        $this->assertSame('fallback', $config->get('CFG_MISSING_KEY', 'fallback'));

        unlink($dir . '/.env');
        rmdir($dir);
    }
}
