<?php

declare(strict_types=1);

namespace LaravelAiReviewer\Diff;

final class DiffParser
{
    /** @return list<DiffFile> */
    public function parse(string $diff): array
    {
        $files = [];
        $path = null;
        $deleted = false;
        $binary = false;
        $lines = [];
        $inHunk = false;
        $newNo = 0;

        foreach (preg_split('/\R/', $diff) ?: [] as $line) {
            if (str_starts_with($line, 'diff --git ')) {
                $file = $this->finish($path, $binary, $lines, $deleted);
                if ($file !== null) {
                    $files[] = $file;
                }
                $deleted = false;
                $binary = false;
                $lines = [];
                $inHunk = false;
                $path = preg_match('#^diff --git a/.+? b/(.+)$#', $line, $m) ? $m[1] : null;
                continue;
            }

            if ($path === null) {
                continue;
            }

            if (str_starts_with($line, '@@')) {
                if (preg_match('/^@@ -\d+(?:,\d+)? \+(\d+)/', $line, $m)) {
                    $newNo = (int) $m[1];
                    $inHunk = true;
                }
                continue;
            }

            if (! $inHunk) {
                if (str_starts_with($line, '+++ ')) {
                    $target = substr($line, 4);
                    if ($target === '/dev/null') {
                        $deleted = true;
                    } elseif (str_starts_with($target, 'b/')) {
                        $path = substr($target, 2);
                    }
                } elseif (str_starts_with($line, 'deleted file mode')) {
                    $deleted = true;
                } elseif (str_starts_with($line, 'Binary files')) {
                    $binary = true;
                }
                continue;
            }

            $type = $line === '' ? ' ' : $line[0];

            if ($type === '\\') {
                continue; // "\ No newline at end of file"
            }

            $text = $line === '' ? '' : substr($line, 1);

            if ($type === '+') {
                $lines[] = ['type' => '+', 'new' => $newNo++, 'text' => $text];
            } elseif ($type === '-') {
                $lines[] = ['type' => '-', 'new' => null, 'text' => $text];
            } else {
                $lines[] = ['type' => ' ', 'new' => $newNo++, 'text' => $text];
            }
        }

        $file = $this->finish($path, $binary, $lines, $deleted);
        if ($file !== null) {
            $files[] = $file;
        }

        return $files;
    }

    /**
     * @param list<array{type: string, new: int|null, text: string}> $lines
     */
    private function finish(?string $path, bool $binary, array $lines, bool $deleted): ?DiffFile
    {
        if ($path === null || $binary) {
            return null;
        }

        return new DiffFile($path, $lines, $deleted);
    }
}