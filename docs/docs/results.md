# Results

| Run | Model | Rules version | Planted found | Bonus found | Findings on clean code |
|---|---|---|---|---|---|
| PR 1: vulnerable search | gemini-4-hydrogen | baseline | 1/1 | 2/2 | n/a |
| PR 2: safe search | gemini-4-hydrogen | baseline | n/a | n/a | 0 |

## Scorer output (PR 1)

    Findings:  3
    Recall:    3/3
    Precision: 3/3
    Findings on files that should be clean: 0

## Notes

- Each row is a single run, so these numbers show the tool works end to end, not how accurate it is in general.
- The planted issue is the SQL injection (VULN-01). The two bonus issues (missing input validation, unbounded query) were not planted.
- The clean PR adds the same search feature with validation, the query builder and pagination, and produced no findings.
- Wording varies between runs even at temperature 0, so the scorer matches on keywords, not exact titles.

### PR 3: undefined method (feature/broken-call)

| Setup | Findings | Caught `Post::newestFirst()` (line 117) |
|---|---|---|
| gemini-4-hydrogen alone | 0 | no |
| gemini-4-hydrogen + PHPStan (level 5) | 1 | yes, HIGH, correct fix |

One run each, so this shows the pipeline works, not a measured rate.
