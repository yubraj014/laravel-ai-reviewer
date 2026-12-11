<?php

declare(strict_types=1);

namespace LaravelAiReviewer\Context;

final class ToolContext
{
    /** @var array<string,list<string>> */
    private array $byFile = [];

    public function addPhpstan(string $json, string $projectRoot , string $pathPrefix = ''): void
    {
        $data = json_decode($json, true);
        $root = rtrim($projectRoot, '/') . '/';
         $prefix = $pathPrefix === '' ? '' : rtrim($pathPrefix, '/') . '/';
        foreach (($data['files'] ?? []) as $path => $info) {
            $relative = $prefix . (str_starts_with($path, $root) ? substr($path, strlen($root)) : $path);
            foreach (($info['messages'] ?? []) as $m) {
                $this->byFile[$relative][] = sprintf('PHPStan line %d: %s', $m['line'] ?? 0, $m['message'] ?? '');
            }
        }
    }

    public function addSemgrep(string $json): void
    {
        $data = json_decode($json, true);

        foreach (($data['results'] ?? []) as $r) {
            $this->byFile[$r['path'] ?? ''][] = sprintf(
                'Semgrep line %d (%s): %s',
                $r['start']['line'] ?? 0,
                $r['check_id'] ?? 'rule',
                $r['extra']['message'] ?? '',
            );
        }
    }

    /** @return list<string> */
    public function forFile(string $path): array
    {
        return $this->byFile[$path] ?? [];
    }
}
