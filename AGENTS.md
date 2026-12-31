# Clico — Agent Entry Point

Clico (`Webbtj\Clico\`) is a **zero-runtime-dependency, cross-platform PHP 8.3+ CLI output, prompt, animation, and TUI library** (`"require": { "php": "^8.3" }`).

## Session Start (Read First)
1. `.agents/context/decisions.md` — locked design rules (do not contradict without asking)
2. `.agents/context/session-log.md` — latest handoff notes and next action
3. `.agents/context/architecture.md` — layer boundaries and file layout
4. `.agents/context/roadmap.md` — implementation-ready specs, test layers, and dependency graph (paired with public `README.md` `## Roadmap`)

## Core Rules
- **Zero runtime dependencies & no `ext-mbstring`:** Pure PHP 8.3+ only in `src/`. Use `declare(strict_types=1);` in every PHP file.
- **Explicit typed APIs first:** Avoid magic `__call()` and implicit string DSLs. Shorthand syntax (`TagParser`, `%placeholder%`, `&File` mnemonics) is opt-in only, and explicit props always override shorthand.
- **No direct I/O outside `Support/Stream*`:** Never call `echo`, `fwrite`, `fgets`, or `getenv()` inside `Style/`, `Theme/`, or `Components/`. Route through `OutputInterface`, `InputInterface`, and `Capabilities`.
- **Fail loud, degrade safely:** Throw on invalid config (empty spinner frames, mismatched widths, speed `<= 0`, duplicate menu shortcuts, unmasked password fallback). Fall back predictably on non-TTY, legacy non-VT100 consoles, and missing raw-mode drivers.
- **Public repo hygiene:** Keep private/internal workflow notes, confidential client/third-party references, and local paths out of `README.md`, `src/`, `tests/`, docs, commit messages, PRs, and issues.
- **Out of scope:** Do not add `argv`/flag parsing or shell autocompletion.
- **Stay on Track A** unless explicitly asked to work on a Track B phase. Keep diffs small and focused.

## Shared Skills (`.agents/skills/`)
- `implement-clico` (`.agents/skills/implement-clico/SKILL.md`) — pick the next incomplete item from `.agents/context/roadmap.md`, implement it, write/run all required test layers, update `README.md` and `roadmap.md`, and propagate downstream task changes.
- `verify-clico` (`.agents/skills/verify-clico/SKILL.md`) — run Composer validation, PHPStan level 8+, PHPUnit 12, Alpine/fallback checks, and `tui-test`.
- `commit-clico` (`.agents/skills/commit-clico/SKILL.md`) — update completed `README.md` roadmap checkboxes and create a Conventional Commits 1.0.0 commit after approval.
- `push-clico` (`.agents/skills/push-clico/SKILL.md`) — audit outgoing commits, check remote divergence, and safely push branches (plus explicitly approved tags).

## Key Commands
```bash
composer validate --strict
vendor/bin/phpstan analyse          # Level 8+
vendor/bin/phpunit                  # Unit tests (PHP 8.3 / 8.4 / 8.5)
tui-test                            # Real-PTY E2E checks (tests/fixtures/)
make run SCRIPT=_smoke.php          # Manual cross-terminal smoke probe
```
Additional installed PHP binaries on macOS (Homebrew): `/opt/homebrew/opt/php@8.4/bin/php` and `/opt/homebrew/opt/php@8.5/bin/php`.

## Working With Shared Context
- Use `implement-clico` to execute one roadmap item end-to-end and keep `.agents/context/roadmap.md` + downstream tasks accurate.
- Use `commit-clico` when committing so `README.md`'s public `## Roadmap` checkboxes stay aligned with landed Conventional Commits.
- Update `.agents/context/session-log.md` with a concise dated handoff note (`what changed / tests run / downstream updates / what's next`) at the end of every milestone.
- Record newly agreed design choices in `.agents/context/decisions.md`.
- Keep this file short; put detailed rules and history in `.agents/context/`.
- Note: Freebuff loads `AGENTS.md` and ignores `CLAUDE.md` if both exist. If using Claude Code too, keep `CLAUDE.md` as a 1-line `@AGENTS.md` pointer.
