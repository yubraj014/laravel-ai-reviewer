# Laravel AI Reviewer

A GitHub Action that reviews pull requests on Laravel/PHP projects. It reads the diff, adds PHPStan results as facts, asks an LLM for strict JSON findings, and posts them as inline review comments.

Built from scratch in PHP 8.3 with no framework, tests first, using a free-tier model.

![Inline comment on a pull request](docs/images/pr-inline-comment.png)

## What it does

- Parses the unified diff and reviews only the lines a PR added.
- Sends one request per file, with Laravel rules (`rules/laravel.md`) that also say what **not** to flag, to keep false positives down.
- Never trusts model output. Findings are validated, unknown severities are downgraded to medium, incomplete findings are dropped, and findings on lines that are not in the diff are moved to the summary instead of being pinned to a wrong line.
- Feeds PHPStan/Larastan results (and optionally Semgrep) into the prompt as facts, so the model reports real errors instead of guessing.
- Posts inline comments on the pull request, and falls back to a summary-only review if GitHub rejects a line.

## How it works

```
PR diff ──► DiffParser ──► per-file prompt ──► LLM (JSON mode) ──► FindingParser ──► Reporter
                              ▲                                          │
   rules/laravel.md ──────────┤                                          ├─► console / JSON
   PHPStan + Semgrep notes ───┘                                          └─► GitHub PR review
```

| Part | File |
|---|---|
| Diff parsing with new-file line numbers | `src/Diff/` |
| OpenAI-compatible client with retries and backoff | `src/Llm/` |
| Prompt and rules | `src/Prompt/`, `rules/laravel.md` |
| Validation of model output | `src/Review/FindingParser.php` |
| Static analysis notes | `src/Context/ToolContext.php` |
| GitHub review posting | `src/GitHub/ReviewPoster.php` |
| CLI | `bin/review`, `bin/post-comments`, `bin/score` |

## Results

Full table and notes in [docs/results.md](docs/docs/results.md). Model: `gemini-4-hydrogen`, one run per row.

| Run | Planted found | Bonus found | Findings on clean code |
|---|---|---|---|
| PR 1: vulnerable search | 1/1 (SQL injection) | 2/2 (missing validation, unbounded query) | n/a |
| PR 2: safe search | n/a | n/a | 0 |

Scorer output for PR 1: 3 findings, recall 3/3, precision 3/3.

Adding static analysis (PHPStan level 5) on a PR that calls an undefined method:

| Setup | Findings | Caught `Post::newestFirst()` |
|---|---|---|
| Model alone | 0 | no |
| Model + PHPStan | 1 | yes, HIGH, correct fix |

Each row is a single run. These numbers show that the tool works end to end, not how accurate it is in general. Wording varies between runs even at temperature 0, so the scorer matches keywords, not exact titles.

## Use it in your repo

1. Add a workflow like the one in the test bed, [`<TESTBED-REPO>`](https://github.com/yubraj014/testbed/blob/main/.github/workflows/ai-review.yml), at `.github/workflows/ai-review.yml`.
2. In **Settings > Secrets and variables > Actions**, set:
   - Secret `LLM_API_KEY`
   - Variables `LLM_BASE_URL` and `LLM_MODEL`
3. Use any OpenAI-compatible endpoint, for example:

| Provider | `LLM_BASE_URL` |
|---|---|
| Gemini | `https://generativelanguage.googleapis.com/v1beta/openai/` |




## Run it locally

```bash
cp .env.example .env            # then fill in your own values;
docker compose run --rm app composer install
docker compose run --rm app php bin/review --diff=my.diff --dry-run
```


## Tests

```bash
docker compose run --rm app vendor/bin/phpunit
```

The suite runs without network access and without an API key. A `FakeClient` stands in for the model.

## Security

- **The model has no tools.** It can only return JSON, which is validated before use, so a prompt injection hidden in a diff cannot make it run anything.
- The workflow uses `pull_request`, not `pull_request_target`, and skips pull requests from forks, which get no secrets.
- The test bed is intentionally vulnerable and must never be deployed.

## Limitations

- LLM suggestions can be wrong, and sometimes invalid. Treat findings as advice, not a gate.
- Free-tier models have rate limits and occasional 503s. The client retries with backoff.
- Tested on one small Laravel app and one model.
- It reviews added lines only, so it does not see problems that sit in code the PR did not touch.

## Roadmap

- Test generation for changed code, run only in disposable containers without secrets.
- A larger test bed and more than one model, to measure accuracy instead of a single run.

## License

MIT, see [LICENSE](LICENSE) (added in the next step).