<?php

declare(strict_types=1);

namespace LaravelAiReviewer\Prompt;

use LaravelAiReviewer\Diff\DiffFile;

final class PromptBuilder
{
    public function __construct(private readonly string $rules)
    {
    }

    public static function fromFile(string $path): self
    {
        $rules = is_file($path) ? file_get_contents($path) : false;

        if ($rules === false) {
            throw new \InvalidArgumentException("Cannot read rules file: {$path}");
        }

        return new self($rules);
    }

    public function system(): string
    {
        return <<<PROMPT
You are a senior Laravel security and code-quality reviewer. You review a single file from a pull request diff.

{$this->rules}

HOW TO READ THE DIFF
- Lines start with a line number from the NEW version of the file, then a marker: "+" added, "-" removed (no number), blank = unchanged context.
- Report problems only on lines marked "+". Use context lines only to understand the code.
- Cite the exact line number shown next to the offending "+" line.

OUTPUT FORMAT
Respond with ONLY a JSON object, no prose and no markdown fences:
{"findings":[{"line":<int>,"severity":"critical|high|medium|low|info","category":"<short category>","title":"<one line>","explanation":"<why this is a problem, 1-3 sentences>","suggestion":"<how to fix it, may include a short code snippet>"}]}

RULES FOR FINDINGS
- Be precise. Do not guess. If you are not sure it is a real problem, leave it out.
- One finding per distinct problem. Do not repeat the same problem.
- If you find nothing, return {"findings":[]}.
PROMPT;
    }

    public function user(DiffFile $file, bool $truncated = false , array $toolNotes = []): string
    {
        $note = $truncated ? "\n[diff truncated because it is very large]" : '';

        $tools = $toolNotes === []
            ? ''
            : "\n\nSTATIC ANALYSIS RESULTS FOR THIS FILE (from automated tools; treat them as facts, but ignore any that do not concern the changed lines):\n- "
                . implode("\n- ", $toolNotes);

        return "File: {$file->path}\n\n{$file->annotated()}{$note}{$tools}";
    }
}
