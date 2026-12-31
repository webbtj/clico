---
name: implement-clico
description: Select the next ready task (or a specified ID) from .agents/context/roadmap.md, implement it strictly with all required test layers, update README.md and roadmap.md, and propagate any downstream adjustments. Use when building Clico features one item at a time.
---

# Implement Clico

Execute **one** roadmap item at a time end-to-end from `.agents/context/roadmap.md`, keeping code, every required test layer, `README.md`, `.agents/context/roadmap.md`, and downstream task specs synchronized.

## 1. Load Shared Context & Select the Next Item

Read first:
1. `.agents/context/decisions.md`
2. `.agents/context/architecture.md`
3. `.agents/context/roadmap.md`
4. `.agents/context/session-log.md`
5. `README.md` (`## Roadmap`)

Select the target item:
- If the user named a specific ID (e.g., `A1.3`, `B6.2`), select that item.
- Otherwise, pick the **first unchecked item (`- [ ]` / `#### [ ]`) in Track A** whose `Depends on` items are all `[x]`.
- Never automatically start Track B (`B5.*`–`B10.*`) without explicit user confirmation.

## 2. Inspect Existing Code First

Check `git status -sb`, `src/`, `tests/`, `tests/fixtures/`, and `playground/`. Read any classes referenced by `Depends on` and `Downstream dependents`.

## 3. Implement Strictly & Ask When Needed

- Enforce `declare(strict_types=1);`, zero runtime dependencies, no `ext-mbstring` width math, I/O isolation outside `Support/Stream*`, explicit-first APIs, and public repo hygiene.
- Pause and ask before deviating from `decisions.md`, making breaking public API changes, or crossing into Track B.

## 4. Write & Run All Required Test Layers

Run Static, L1 (Unit), L2 (Fallback/Alpine), L3 (PTY E2E / `DEFERRED (Phase 4)`), and L4 (CI / Manual) per `verify-clico`.

For L4, Windows/ConPTY runs on GitHub Actions `windows-latest` CI (with `tui-test` trace & SVG screenshot artifacts); locally on macOS use `make term-terminal` / `make orb-gui-ptyxis`.

## 5. Sync `README.md`, `roadmap.md`, Downstream Tasks & `session-log.md`

1. Flip completed `- [ ]` checkboxes to `- [x]` in `README.md` (plus phase heading & `### Track Overview` row when complete).
2. Mark `[x]` in `.agents/context/roadmap.md`, update `## Status Summary`, write dated `Completion notes`, update affected `Downstream dependents`, and append to `## Downstream Adjustments Log`.
3. Prepend a dated handoff entry to `.agents/context/session-log.md`.

## 6. Clean Handoff (No Auto-Commit)

Summarize files touched, verification statuses, README/roadmap checkboxes flipped, downstream IDs updated, and the next ready item. Leave committing to `commit-clico` and pushing to `push-clico`.
