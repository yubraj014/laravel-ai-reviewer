<?php

declare(strict_types=1);

namespace LaravelAiReviewer\Review;

use LaravelAiReviewer\Diff\DiffFile;
use LaravelAiReviewer\Llm\LlmClient;
use LaravelAiReviewer\Llm\LlmException;
use LaravelAiReviewer\Prompt\PromptBuilder;
use LaravelAiReviewer\Context\ToolContext;

final class Reviewer
{
    public function __construct(
        private readonly LlmClient $llm,
        private readonly PromptBuilder $prompts,
        private readonly FindingParser $parser = new FindingParser(),
        private readonly int $maxChars = 24000,
        private readonly ?ToolContext $tools = null,
    ) {
    }

    /**
     * @param list<DiffFile> $files
     * @param (callable(string):void)|null $onProgress
     */
    public function review(array $files, ?callable $onProgress = null): ReviewResult
    {
        $findings = [];
        $skipped = [];
        $errors = [];
        $reviewed = 0;

        foreach ($files as $file) {
            if (! $file->isReviewable()) {
                $skipped[] = $file->path;
                continue;
            }

            if ($onProgress !== null) {
                $onProgress($file->path);
            }

            $reviewed++;
            $truncated = false;
            $view = $file;

            if (strlen($file->annotated()) > $this->maxChars) {
                $truncated = true;
                $view = $this->truncate($file);
            }

            try {
              $raw = $this->llm->complete(
                    $this->prompts->system(),
                    $this->prompts->user($view, $truncated, $this->tools?->forFile($file->path) ?? []),
                );
            } catch (LlmException $e) {
                $errors[] = "{$file->path}: {$e->getMessage()}";
                continue;
            }

            $result = $this->parser->parse($raw, $file->path);

            if ($result->error !== null) {
                $errors[] = "{$file->path}: {$result->error}";
                continue;
            }

            $added = array_flip($file->addedLineNumbers());

            foreach ($result->findings as $finding) {
                $findings[] = ($finding->line !== null && ! isset($added[$finding->line]))
                    ? $finding->withLine(null)
                    : $finding;
            }
        }

        usort($findings, fn (Finding $a, Finding $b) => [$b->rank(), $a->file, $a->line ?? PHP_INT_MAX]
            <=> [$a->rank(), $b->file, $b->line ?? PHP_INT_MAX]);

        return new ReviewResult($findings, $skipped, $errors, $reviewed);
    }

    private function truncate(DiffFile $file): DiffFile
    {
        $kept = [];
        $size = 0;

        foreach ($file->lines as $line) {
            $size += strlen($line['text']) + 8;
            if ($size > $this->maxChars) {
                break;
            }
            $kept[] = $line;
        }

        return new DiffFile($file->path, $kept, $file->deleted);
    }
}
