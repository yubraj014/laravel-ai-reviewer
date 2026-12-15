# Security

## Reporting a vulnerability

Please report security problems privately through GitHub's
"Report a vulnerability" button on the Security tab of this repository.
Do not open a public issue for them.

## Design notes

- The review model has no tools. It can only return JSON, which is validated
  before use.
- The recommended workflow uses `pull_request`, not `pull_request_target`,
  and skips pull requests from forks.
- API keys must only live in `.env` (git-ignored) or in GitHub secrets.
- Diffs and code are sent to the configured LLM provider. Do not use this
  on code you are not allowed to share with that provider.
- Model suggestions can be wrong or insecure. Review them before applying.
