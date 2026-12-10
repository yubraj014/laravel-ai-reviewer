<?php

declare(strict_types=1);

namespace LaravelAiReviewer\Tests;

use LaravelAiReviewer\Diff\DiffParser;
use PHPUnit\Framework\TestCase;

final class DiffParserTest extends TestCase
{
    private const DIFF = <<<'DIFF'
diff --git a/app/Http/Controllers/BookController.php b/app/Http/Controllers/BookController.php
index 111..222 100644
--- a/app/Http/Controllers/BookController.php
+++ b/app/Http/Controllers/BookController.php
@@ -10,4 +10,5 @@ class BookController
     public function index()
     {
-        return Book::all();
+        $term = request('q');
+        return DB::select("SELECT * FROM books WHERE title LIKE '%$term%'");
     }
diff --git a/vendor/foo/bar.php b/vendor/foo/bar.php
new file mode 100644
--- /dev/null
+++ b/vendor/foo/bar.php
@@ -0,0 +1,1 @@
+<?php
diff --git a/old.php b/old.php
deleted file mode 100644
--- a/old.php
+++ /dev/null
@@ -1,1 +0,0 @@
-<?php
diff --git a/logo.png b/logo.png
Binary files a/logo.png and b/logo.png differ
DIFF;

    public function test_parses_files_and_line_numbers(): void
    {
        $files = (new DiffParser())->parse(self::DIFF);

        $this->assertCount(3, $files); // the binary file is ignored
        $this->assertSame('app/Http/Controllers/BookController.php', $files[0]->path);
        $this->assertSame([12, 13], $files[0]->addedLineNumbers());
    }

    public function test_removed_lines_have_no_new_line_number(): void
    {
        $file = (new DiffParser())->parse(self::DIFF)[0];
        $removed = array_values(array_filter($file->lines, fn ($l) => $l['type'] === '-'));

        $this->assertCount(1, $removed);
        $this->assertNull($removed[0]['new']);
    }

    public function test_reviewable_rules(): void
    {
        [$controller, $vendor, $deleted] = (new DiffParser())->parse(self::DIFF);

        $this->assertTrue($controller->isReviewable());
        $this->assertFalse($vendor->isReviewable());
        $this->assertFalse($deleted->isReviewable());
    }

    public function test_annotated_output_shows_new_line_numbers(): void
    {
        $file = (new DiffParser())->parse(self::DIFF)[0];

        $this->assertStringContainsString('   12 + ', $file->annotated());
    }
}
