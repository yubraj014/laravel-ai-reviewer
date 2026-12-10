<?php

declare(strict_types=1);

namespace LaravelAiReviewer;

final class Config
{
    /** @param array<string,string> $values */
    private function __construct(private readonly array $values)
    {
    }

    public static function load(string $dir): self
    {
        $values = [];
        $file = rtrim($dir, '/') . '/.env';

        if (is_file($file)) {
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || ! str_contains($line, '=')) {
                    continue;
                }
                [$key, $value] = explode('=', $line, 2);
                $values[trim($key)] = trim(trim($value), "\"'");
            }
        }

        return new self($values);
    }

    public function get(string $key, string $default = ''): string
    {
        $env = getenv($key);

        return $env !== false ? $env : ($this->values[$key] ?? $default);
    }
}
