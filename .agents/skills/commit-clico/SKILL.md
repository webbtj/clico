---
name: commit-clico
description: Stage changes, update matching Roadmap checkboxes in README.md, and create a Conventional Commits 1.0.0 git commit. Use when the user asks to commit, save progress, or write a commit message for Clico.
---

# Commit Clico

Follow **Conventional Commits 1.0.0** and keep the public `README.md` roadmap accurately updated with every commit.

## 1. Inspect State & Hygiene First

```bash
git status -sb
git branch --show-current
git diff --stat
git diff --cached --stat
```

Stop if detached `HEAD`, committing straight to `main` unexpectedly, unrelated changes mixed, or forbidden files staged (`.envrc`, `.env`, `.local-lab/`, `*.iso`, `composer.phar`, secrets).

## 2. Check Verification Status

Confirm `verify-clico` passed when `src/`, `tests/`, `composer.json`, `phpstan.neon`, or `phpunit.xml.dist` changed.

## 3. Update `## Roadmap` in `README.md` (Required)

Flip `- [ ]` to `- [x]` only when fully complete with tests; update phase headings and `### Track Overview` when a phase finishes. Stage `README.md` with the commit.

## 4. Format Commit Message (Conventional Commits 1.0.0)

`<type>[optional scope][!]: <short imperative description>`

Allowed types: `feat`, `fix`, `docs`, `style`, `refactor`, `perf`, `test`, `build`, `ci`, `chore`, `revert`.

## 5. Confirm Before Committing

Show branch, staged files, `git diff --cached README.md`, and the exact proposed commit message, then wait for approval.

## 6. Execute & Report

Commit via `git commit -F - <<'EOF' ... EOF`. Never use `--no-verify`, never `--amend` unless asked, and never auto-push.
