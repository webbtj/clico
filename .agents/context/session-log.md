# Clico Session Log

Append concise dated handoff notes here at the end of every milestone (`what changed / tests run / downstream updates / what's next`). Keep newest entries at the top.

---

## 2027-01-01 — `A4.3` GitHub Actions Workflow
- **What changed:** Added `.github/workflows/ci.yml` with `ubuntu-latest`, `macos-latest`, and `windows-latest` × PHP `8.3`–`8.5` plus experimental `8.6` cells. Jobs install Composer dependencies, run `composer validate --strict`, PHPStan, PHPUnit, install pinned `tui-test` `0.1.2`, run `php tests/e2e/run.php`, and upload `traces/` as per-matrix artifacts with `if: always()`. Updated `README.md`, `.agents/context/roadmap.md`, and `.agents/context/session-log.md`.
- **Tests run:** `composer validate --strict`; PHPStan level 8+; PHPUnit 12 on PHP 8.3, 8.4, and 8.5; `php tests/e2e/run.php`; workflow YAML syntax validation; static `strict_types`, I/O, and `mb_*` scans; `git diff --check`.
- **Downstream updates:** `A4.4` must confirm the new cross-platform CI is green, including `windows-latest` ConPTY with uploaded trace and SVG artifacts, then verify the Track A release baseline.
- **Next steps:** `A4.4` Phase 4 exit gate after CI runs on GitHub.

## 2027-01-01 — `A4.2` `tui-test` Suite
- **What changed:** Added `tests/e2e/run.php` and `tests/e2e/README.md`. The suite runs the fixtures through `tui-test` at 40x12 with `COLUMNS=40`, verifies PTY capabilities, styled color cells, `NO_COLOR` precedence, legacy/ASCII fallback, `Ask` input, narrow redraws, progress/spinner output, piped non-TTY fallback, and `Ctrl+C` cursor hide/restore. Each scenario writes a trace and SVG screenshot under `traces/<scenario>/`. Updated `README.md`, `tests/fixtures/README.md`, `.agents/context/roadmap.md`, and `.agents/context/session-log.md`.
- **Tests run:** `composer validate --strict`; PHPStan level 8+; PHPUnit 12 on PHP 8.3, 8.4, and 8.5; `php tests/e2e/run.php` real-PTY suite; piped fixture checks; Alpine `php:8.3-cli-alpine` PHPUnit run; static `strict_types`, I/O, and `mb_*` scans; `git diff --check`.
- **Downstream updates:** `A4.3` can wire the suite and `traces/` artifact uploads into the GitHub Actions matrix; `A4.2` is complete.
- **Next steps:** `A4.3` GitHub Actions workflow.

## 2027-01-01 — `A4.1` PTY Fixtures
- **What changed:** Added runnable fixtures under `tests/fixtures/`: `style.php`, `capabilities.php`, `ask.php`, `live-line.php`, `progress.php`, `spinner.php`, and `cursor-interrupt.php`, plus `tests/fixtures/README.md`. Fixtures use `Clico` with `OutputTarget::Stdout` for PTY and piped capture. Updated `README.md`, `.agents/context/roadmap.md`, and `.agents/context/session-log.md`.
- **Tests run:** `composer validate --strict`; PHPStan level 8+; PHPUnit 12 on PHP 8.3, 8.4, and 8.5; static `strict_types`, I/O, and `mb_*` scans; fixture smoke runs in PTY and piped/fallback modes; Alpine `php:8.3-cli-alpine` PHPUnit run; `git diff --check`.
- **Downstream updates:** `A4.2` can drive these fixtures with `tui-test` for real-PTY output, fallback, narrow-redraw, and cursor-restoration assertions; `A4.1` is complete.
- **Next steps:** `A4.2` `tui-test` suite.

## 2027-01-01 — `A3.5` Phase 3 Exit Gate
- **What changed:** Added narrow-terminal truncation tests for `ProgressBar` and `Spinner`, plus Spinner speed clamp boundary coverage in `tests/Components/SpinnerTest.php`. Existing coverage already covers fallback modes, validation errors, and cursor restoration. Updated `README.md` (Phase 3 heading and exit gate checked), `.agents/context/roadmap.md`, and `.agents/context/session-log.md`.
- **Tests run:** `composer validate --strict`; PHPStan level 8+; PHPUnit 12 on PHP 8.3, 8.4, and 8.5; static `strict_types`, I/O, and `mb_*` scans; Alpine `php:8.3-cli-alpine` PHPUnit run; `tui-test` availability check; `git diff --check`.
- **Downstream updates:** Phase 3 is complete. `A4.1` PTY fixtures are the next ready Track A item; `B6.5`, `B7.1`–`B7.2`, and later live UI work can reuse the Phase 3 components.
- **Next steps:** `A4.1` runnable PTY fixtures in `tests/fixtures/`.

## 2027-01-01 — `A3.4` Spinner
- **What changed:** Added `src/Components/Spinner.php` with Braille/ASCII defaults, custom frames and speed, validation, a 20 ms clamp, `tick()`, idempotent `finish()`, cursor hiding/restoration through `CursorGuard`, and fork-based `spin(callable $work, ?string $finalMessage = null)` with synchronous fallback. Added `tests/Components/SpinnerTest.php`, and updated `README.md`, `.agents/context/roadmap.md`, and `.agents/context/session-log.md`.
- **Tests run:** `composer validate --strict`; PHPStan level 8+; PHPUnit 12 on PHP 8.3, 8.4, and 8.5; static `strict_types`, I/O, and `mb_*` scans; Alpine `php:8.3-cli-alpine` PHPUnit run; `git diff --check`.
- **Downstream updates:** `A3.5` can run the Phase 3 exit-gate test sweep; `B7.1`–`B7.2` can reuse the spinner lifecycle and cursor-cleanup pattern.
- **Next steps:** `A3.5` Phase 3 exit-gate tests.

## 2027-01-01 — `A3.3` ProgressBar
- **What changed:** Added `src/Components/ProgressBar.php` with `advance()`, `setCurrent()`, and `finish()` on top of `LiveLine`. It renders optional labels, Unicode or ASCII bars, percentages, counts, non-TTY milestone lines, and final lines, with validation and idempotent finish. Added `tests/Components/ProgressBarTest.php`, and updated `README.md`, `.agents/context/roadmap.md`, and `.agents/context/session-log.md`.
- **Tests run:** `composer validate --strict`; PHPStan level 8+; PHPUnit 12 on PHP 8.3, 8.4, and 8.5; static `strict_types`, I/O, and `mb_*` scans; Alpine `php:8.3-cli-alpine` PHPUnit run; `git diff --check`.
- **Downstream updates:** `B6.5` can add `iterate()`, `$resumeAt`, and `ProgressSnapshot` formatters; `A3.4` `Spinner` is the next ready item and can follow the same `LiveLine` pattern.
- **Next steps:** `A3.4` `Spinner`.

## 2027-01-01 — `A3.2` LiveLine
- **What changed:** Added `src/Components/LiveLine.php` with `start()`, `update()`, and `finish()`. It supports VT100 `\r\033[2K`, legacy `\r` padding to the previous visible width, non-TTY/dumb start-and-final lines, `hrtime(true)` throttling with `minIntervalMs` and an injectable clock, ANSI-aware `width() - 1` truncation, and validation errors. Added `tests/Components/LiveLineTest.php`, and updated `README.md`, `.agents/context/roadmap.md`, and `.agents/context/session-log.md`.
- **Tests run:** `composer validate --strict`; PHPStan level 8+; PHPUnit 12 on PHP 8.3, 8.4, and 8.5; static `strict_types`, I/O, and `mb_*` scans; Alpine `php:8.3-cli-alpine` PHPUnit run; `git diff --check`.
- **Downstream updates:** `A3.3` `ProgressBar` and `A3.4` `Spinner` can build on `LiveLine`; `B7.1`–`B7.2` can follow its redraw fallback conventions. `A3.3` is the next ready item.
- **Next steps:** `A3.3` `ProgressBar`.

## 2027-01-01 — `A3.1` CursorGuard
- **What changed:** Added `src/Support/CursorGuard.php` with `hide()`, `restore()`, and `isHidden()`. It emits `\033[?25l`/`\033[?25h` only when `Capabilities` support VT100, restores once, registers a shutdown handler, and installs `SIGINT` and Windows ctrl handlers when available. Added `tests/Support/CursorGuardTest.php`, and updated `README.md`, `.agents/context/roadmap.md`, and `.agents/context/session-log.md`.
- **Tests run:** `composer validate --strict`; PHPStan level 8+; PHPUnit 12 on PHP 8.3, 8.4, and 8.5; static `strict_types`, I/O, and `mb_*` scans; Alpine `php:8.3-cli-alpine` PHPUnit run; `git diff --check`.
- **Downstream updates:** `A3.2`–`A3.5` can use `CursorGuard` for live redraw/animation cleanup; `B7.1`–`B7.2` and `B9.1` can extend the guard for inline regions and alternate-screen state. `A3.2` is the next ready item.
- **Next steps:** `A3.2` `LiveLine`.

## 2027-01-01 — `A2.4` Phase 2 Exit Gate
- **What changed:** Added exit-gate tests in `tests/Components/AskTest.php` for multiple interactive retries and non-TTY text input with CRLF; existing tests cover text, choices, numeric precedence, retries, CRLF, defaults, and EOF/non-TTY through `BufferedInput`. Updated `README.md`, `.agents/context/roadmap.md`, and `.agents/context/session-log.md`.
- **Tests run:** `composer validate --strict`; PHPStan level 8+; PHPUnit 12 on PHP 8.3, 8.4, and 8.5; static `strict_types`, I/O, and `mb_*` scans; Alpine `php:8.3-cli-alpine` PHPUnit run; `git diff --check`.
- **Downstream updates:** Phase 2 is complete; Phase 3 (`A3.1`–`A3.5`) is the next Track A phase, and `B8.4` can reuse the prompt/timeout contract.
- **Next steps:** `A3.1` `CursorGuard`.

## 2027-01-01 — `A2.3` Ask Retries, Defaults, Non-TTY Behavior, and Timeout Hook
- **What changed:** Extended `Ask::ask()` and `Clico::ask()` with `$default` and `$timeoutSeconds`, CR/LF normalization, an interactive validation retry loop, non-TTY invalid-choice failure, and EOF/timeout default fallback. Added `StreamInput::readLine(?float $timeoutSeconds = null)` using `stream_select()`. Added tests in `tests/Components/AskTest.php`, `tests/ClicoTest.php`, and `tests/Support/StreamInputTest.php`, and updated `README.md`, `.agents/context/roadmap.md`, and `.agents/context/session-log.md`.
- **Tests run:** `composer validate --strict`; PHPStan level 8+; PHPUnit 12 on PHP 8.3, 8.4, and 8.5; static `strict_types`, I/O, and `mb_*` scans; Alpine `php:8.3-cli-alpine` PHPUnit run; `git diff --check`.
- **Downstream updates:** `A2.4` can run the Phase 2 exit-gate test sweep over text, choices, numeric precedence, retries, CRLF, defaults, and EOF/non-TTY; `B8.4` can build unified timeouts on the `$timeoutSeconds` hook and timed stream reads.
- **Next steps:** `A2.4` Phase 2 exit-gate tests.

## 2027-01-01 — `A2.2` Numbered Choices and `allowCustom`
- **What changed:** Extended `Ask::ask()` and `Clico::ask()` with `$choices` and `$allowCustom`. Choices render as a numbered list and valid 1-based input returns a 0-based `int`; with `allowCustom`, other input returns the entered `string`; valid numbers win over custom text. Invalid choices without `allowCustom` throw until the `A2.3` retry loop. Added tests to `tests/Components/AskTest.php` and `tests/ClicoTest.php`, and updated `README.md`, `.agents/context/roadmap.md`, and `.agents/context/session-log.md`.
- **Tests run:** `composer validate --strict`; PHPStan level 8+; PHPUnit 12 on PHP 8.3, 8.4, and 8.5; static `strict_types`, I/O, and `mb_*` scans; Alpine `php:8.3-cli-alpine` PHPUnit run; `git diff --check`.
- **Downstream updates:** `A2.3` can replace the invalid-choice exception with a retry loop and add defaults, non-TTY/EOF behavior, and the timeout hook; `A2.2` is complete.
- **Next steps:** `A2.3` CRLF normalization, validation retry loop, defaults, EOF/non-TTY behavior, and `$timeoutSeconds` hook.

## 2027-01-01 — `A2.1` Line-Based `Ask` Component and Facade Shortcut
- **What changed:** Added `src/Components/Ask.php` (`Ask::ask()` writes `"$question: "` through `OutputInterface` and returns `InputInterface::readLine()` or `null` at EOF) and `Clico::ask()` as a typed shortcut. Added `tests/Components/AskTest.php`, extended `tests/ClicoTest.php`, and updated `README.md`, `.agents/context/roadmap.md`, and `.agents/context/session-log.md`.
- **Tests run:** `composer validate --strict`; PHPStan level 8+; PHPUnit 12 on PHP 8.3, 8.4, and 8.5; static `strict_types`, I/O, and `mb_*` scans; Alpine `php:8.3-cli-alpine` PHPUnit run; `git diff --check`.
- **Downstream updates:** `A2.2` and `A2.3` can extend `Ask` with choices, validation, defaults, non-TTY/EOF behavior, and timeout hooks; `A2.1` is complete.
- **Next steps:** `A2.2` numbered choices with 0-based `int` return and `allowCustom` `string` return.

## 2027-01-01 — `A1.7` Thin Typed `Clico` Facade
- **What changed:** Added `src/Clico.php` with typed constructor injection (`OutputInterface`, `InputInterface`, `Capabilities`, `Verbosity`, `OutputTarget`), default `StreamOutput`/`StreamInput` wiring, capability derivation from the output stream, accessors, and fluent `write()`, `writeln()`, and `render(Renderable)` shortcuts. Added `tests/ClicoTest.php`, and updated `README.md`, `.agents/context/roadmap.md`, and `.agents/context/session-log.md`.
- **Tests run:** `composer validate --strict`; PHPStan level 8+; PHPUnit 12 on PHP 8.3, 8.4, and 8.5; static `strict_types`, I/O, and `mb_*` scans; Alpine `php:8.3-cli-alpine` PHPUnit run.
- **Downstream updates:** Phase 1 is complete; `A2.1`–`A2.4`, `A3.1`–`A3.5`, and `B5.3` can build on the typed facade, with `A2.1` adding the `ask()` shortcut.
- **Next steps:** `A2.1` `Components/Ask.php` and `$clico->ask(...)` facade shortcut.

## 2027-01-01 — `A1.6` Color, Style, and AnsiRenderer
- **What changed:** Added `src/Style/Color.php` (named ANSI-16 factories, 256-palette index, RGB/hex, and palette RGB resolution), `src/Style/Style.php` (immutable foreground, background, and eight SGR modifiers), and `src/Style/AnsiRenderer.php` (SGR start/reset/render and `ColorDepth` downgrades). Added `tests/Style/ColorTest.php`, `tests/Style/StyleTest.php`, and `tests/Style/AnsiRendererTest.php`, and updated `README.md`, `.agents/context/roadmap.md`, and `.agents/context/session-log.md`.
- **Tests run:** `composer validate --strict`; PHPStan level 8+; PHPUnit 12 on PHP 8.3, 8.4, and 8.5; static `strict_types`, I/O, and `mb_*` scans; Alpine `php:8.3-cli-alpine` PHPUnit run.
- **Downstream updates:** `A1.7`, `A2.1`–`A2.4`, `A3.2`, `A3.4`, `B5.1`–`B5.3`, `B6.2`, and `B6.3` can consume `Color`, `Style`, and `AnsiRenderer`; `A1.6` is complete.
- **Next steps:** `A1.7` thin typed `Clico` facade and Phase 1 unit + Alpine checks.

## 2027-01-01 — `A1.5` Unicode Width and ANSI Strings
- **What changed:** Added `src/Support/UnicodeWidth.php` (pure-PHP UTF-8 decoder, zero-width and East Asian Wide range tables, ZWJ-aware width, ASCII fast path) and `src/Support/AnsiString.php` (`strip()`, `width()`, `pad()`, `truncate()`, `wrap()` with ANSI awareness and SGR carry-over). Added `tests/Support/UnicodeWidthTest.php` and `tests/Support/AnsiStringTest.php`, and updated `README.md`, `.agents/context/roadmap.md`, and `.agents/context/session-log.md`.
- **Tests run:** `composer validate --strict`; PHPStan level 8+; PHPUnit 12 on PHP 8.3, 8.4, and 8.5; static `strict_types`, I/O, and `mb_*` scans; Alpine `php:8.3-cli-alpine` PHPUnit run.
- **Downstream updates:** `A1.6`, `A1.7`, `A2.1`–`A2.4`, `A3.2`–`A3.5`, `B6.2`, and `B6.3` can use `UnicodeWidth` and `AnsiString` for width, wrapping, padding, and truncation; `A1.5` is complete.
- **Next steps:** `A1.6` immutable `Color`, `Style`, and `AnsiRenderer` with `ColorDepth` downgrades.

## 2027-01-01 — `A1.2` Stream and Buffered I/O
- **What changed:** Added `StreamOutput` (`STDOUT`/`STDERR`/`Auto` target resolution, explicit-stream override, LF writes, injected capabilities/verbosity), `StreamInput` (`STDIN`/stream via `fgets()` with CRLF/CR/LF normalization and EOF `null`), `BufferedOutput` (`contents()`, `clear()`, `null` stream), and `BufferedInput` (scripted lines, CRLF normalization, EOF, interactive toggle) under `src/Support/`. Added unit tests for all four classes and updated `README.md`, `.agents/context/roadmap.md`, and `.agents/context/session-log.md`.
- **Tests run:** `composer validate --strict`; PHPStan level 8+; PHPUnit 12 on PHP 8.3, 8.4, and 8.5; static `strict_types`, I/O, and `mb_*` scans; Alpine `php:8.3-cli-alpine` PHPUnit run.
- **Downstream updates:** `A1.5`–`A1.7`, `A2.1`–`A2.4`, `A3.1`–`A3.5`, and `B5.3` can consume the stream/buffered classes; `A1.5` is the next ready item.
- **Next steps:** `A1.5` pure-PHP `UnicodeWidth` and `AnsiString`.

## 2026-12-31 — `A1.1` Core Contracts
- **What changed:** Added `src/Contracts/OutputInterface.php` (`write()`, `writeln()`, `isInteractive()`, `width()`, `stream()`, `verbosity()`), `src/Contracts/InputInterface.php` (`readLine()`, `isInteractive()`), and `src/Contracts/Renderable.php` (`render(Capabilities $caps): string`). Added signature tests under `tests/Contracts/` and updated `README.md`, `.agents/context/roadmap.md`, `.agents/context/architecture.md`, and `.agents/context/session-log.md`.
- **Tests run:** `composer validate --strict`; PHPStan level 8+; PHPUnit 12 on PHP 8.3, 8.4, and 8.5; static `strict_types`, I/O, and `mb_*` scans; Alpine `php:8.3-cli-alpine` PHPUnit run.
- **Downstream updates:** `A1.2`, `A1.7`, `A2.1`–`A2.4`, `A3.1`–`A3.4`, and Track B components can implement or consume the contracts; `A1.2` is now unblocked.
- **Next steps:** `A1.2` stream and buffered implementations.

## 2026-12-31 — `A1.4` Capabilities
- **What changed:** Added `src/Support/Capabilities.php` with `detect()` and typed getters for interactive TTY, `ColorDepth`, VT100, Unicode, width, and legacy-console state. It implements `NO_COLOR` → `FORCE_COLOR` (`0`–`3`) → TTY → `COLORTERM`/`TERM` → host VT100 precedence, supports `CLICO_FORCE_LEGACY_CONSOLE` and `CLICO_ASCII_ONLY`, and accepts injected env, TTY, width, and VT100 values for deterministic tests. Added `tests/Support/CapabilitiesTest.php` and updated `README.md`, `.agents/context/roadmap.md`, and `.agents/context/session-log.md`.
- **Tests run:** `composer validate --strict`; PHPStan level 8+; PHPUnit 12 on PHP 8.3, 8.4, and 8.5; static `strict_types`, I/O, and `mb_*` scans; Alpine `php:8.3-cli-alpine` PHPUnit run.
- **Downstream updates:** `A1.1`, `A1.2`, `A1.6`, `A1.7`, and `A3.2`–`A3.4` can consume `Capabilities`; `A1.1` is now unblocked.
- **Next steps:** `A1.1` contracts.

## 2026-12-31 — `A1.3` Support Enums
- **What changed:** Added `src/Support/ColorDepth.php` (int-backed ordered tiers `None=0`, `Ansi16=1`, `Ansi256=2`, `TrueColor=3`), `src/Support/OutputTarget.php` (pure enum `Auto`, `Stdout`, `Stderr`), and `src/Support/Verbosity.php` (int-backed `Silent=-2`..`Debug=3`). Added unit tests under `tests/Support/` and removed the `src/.gitkeep` placeholder. Updated `README.md`, `.agents/context/roadmap.md`, and `.agents/context/architecture.md`.
- **Tests run:** `composer validate --strict`; PHPStan level 8+; PHPUnit 12 on PHP 8.3, 8.4, and 8.5; static `strict_types` and I/O scans; Alpine `php:8.3-cli-alpine` PHPUnit run.
- **Downstream updates:** `A1.1`, `A1.2`, `A1.4`, `A1.6`, and `B5.3` can import real enum types; `A1.3` is complete.
- **Next steps:** `A1.4` `Capabilities`, then `A1.1` contracts.

## 2026-12-31 — `A0.5` Phase 0 Exit Gate
- **What changed:** Removed legacy v1 `src/` classes (`Text`, `Table`, `Row`, `Column`; preserved at tag `v1.0.0`) and added `src/.gitkeep` plus `tests/BaselineTest.php`. Recorded the decision in `.agents/context/decisions.md`, marked `A0.5` and Phase 0 complete in `README.md` / `.agents/context/roadmap.md`, and logged the downstream effect.
- **Tests run:** `composer validate --strict`; PHPStan level 8+; PHPUnit 12 on PHP 8.3, 8.4, and 8.5.
- **Downstream updates:** Phase 0 exit gate now passes, unblocking `A1.1`–`A1.7`.
- **Next steps:** `A1.3` / `A1.4` then `A1.1` for Phase 1.

## 2026-12-31 — `A0.4` Public Roadmap and Track B Issues
- **What changed:** Confirmed the public README overview, requirements, verification commands, and two-track roadmap are on `v2-prep`. Opened six public GitHub Issues for Track B Phases 5–10: #1 Phase 5, #2 Phase 6, #3 Phase 7, #4 Phase 8, #5 Phase 9, #6 Phase 10; each is labeled `enhancement` and carries the phase checklist. Marked `A0.4` complete in `README.md` and `.agents/context/roadmap.md`, and logged the downstream issue links.
- **Tests run:** None (GitHub issue creation and documentation only).
- **Downstream updates:** Track B items `B5.1`–`B10.4` now map to issues #1–#6.
- **Next steps:** `A0.5` — Phase 0 exit gate (`composer validate --strict`, PHPStan level 8+, and PHPUnit 12 passing on PHP 8.3).

## 2026-12-31 — `A0.3` Baseline Config Verified
- **What changed:** Verified `composer.json` (requires only `php: ^8.3`; PHPStan and PHPUnit in `require-dev`), `phpstan.neon` (level 8, `phpVersion: 80300`), and `phpunit.xml.dist` (valid against the PHPUnit 12 schema). No config file needed edits. Marked `A0.3` complete in `README.md` and `.agents/context/roadmap.md`.
- **Tests run:** `composer validate --strict` passed; PHPUnit XSD schema check passed; PHPStan and PHPUnit fail only because `tests/` does not exist and v1 `src/` is not modernized yet (tracked by the `A0.5` exit gate).
- **Downstream updates:** None.
- **Next steps:** `A0.4` — publish the README roadmap and open Track B milestones as GitHub Issues.

## 2026-12-31 — `A0.2` Repo Hygiene, Authorship, and MIT License
- **What changed:** Removed the generated phpDocumentor `docs/` tree (415 files), confirmed Git history shows one author (`TJ Webb` / `webbtj`), and replaced the GPL-3.0 `license` file with an MIT `LICENSE` matching `composer.json` and `README.md`. Marked `A0.2` complete in `README.md` and `.agents/context/roadmap.md`.
- **Tests run:** Static checks only (`composer validate --strict`, file/tree checks, `git diff --check`). No code changed.
- **Downstream updates:** None.
- **Next steps:** `A0.3` — verify `composer.json`, `phpstan.neon`, and `phpunit.xml.dist` baseline configuration.

## 2026-12-31 — `A0.1` v1 Baseline Tag & `v2-prep` Branch Verified
- **What changed:** Confirmed tag `v1.0.0` points at `69b1c06` (same commit as `origin/master`) and branch `v2-prep` tracks `origin/v2-prep`. Marked `A0.1` complete in `README.md` and `.agents/context/roadmap.md`, and set Track A status to in progress.
- **Tests run:** Git state checks only (`git rev-parse v1.0.0`, `git branch -vv`, `git status -sb`). No code changed.
- **Downstream updates:** None. Tag `v1.0.0` remains local only until separately approved for push.
- **Next steps:** `A0.2` — remove generated phpDoc assets, confirm sole authorship, and verify MIT `LICENSE`.

## 2026-12-30 — Windows/ConPTY Verification Moved to GitHub Actions `windows-latest` CI
- **What changed:** Dropped the local UTM Windows 11 VM lab setup. Windows/ConPTY verification now runs in GitHub Actions `windows-latest` CI, where `microsoft/tui-test` bundles ConPTY and uploads trace & SVG screenshot artifacts. Updated `Brewfile` (removed the UTM cask), `Makefile` (removed all Windows VM variables, targets, and help), `.gitignore`, `playground/README.md`, `README.md` Phase 4, `.agents/context/decisions.md`, `.agents/context/roadmap.md` (`A4.2`–`A4.4`, `B8.1`, `B8.3`, L4 shorthand, Status Summary), and `.agents/skills/implement-clico/SKILL.md`. Local macOS verification relies on `CLICO_FORCE_LEGACY_CONSOLE=1`, `CLICO_ASCII_ONLY=1`, `NO_COLOR=1`, `TERM=dumb`, `make term-terminal`, `make shell-pwsh`, and CRLF `BufferedInput` tests.
- **Tests run:** `make -n help`, `make help` (tab check).
- **Downstream updates:** Deleted the local Windows VM lab scripts and build output, plus the hosted Windows ISO and empty VM folder (kept `~/clico-lab/backups/`).
- **Next steps:** Proceed with `A0.1` and the remaining Track A items.

## 2026-12-29 — Project Directory Layout & Local Freebuff Install Updated
- **What changed:** Updated documentation across `Pre-Track-A Local Setup Guide.md`, `Terminal & Shell Lab Setup Guide.md`, `Makefile`, `.agents/context/decisions.md`, and `.agents/context/session-log.md` to reflect the actual layout (`~/Projects/personal/clico/` holds the two setup runbook `.md` files in place; the cloned Git repo sits inside at `~/Projects/personal/clico/clico/`) and local `freebuff` installation inside `.local-lab/npm` (with `NPM_CONFIG_CACHE` in `.local-lab/cache/npm` and `.local-lab/npm/bin` scoped via `.envrc`).
- **Tests run:** None yet (repo setup / pre-Track-A stage).
- **Downstream updates:** `~/clico-lab/` stays separate at Tier 2 (outside the repo and guest mounts).
- **Next steps:**
  1. Run `~/Projects/personal/clico/pre-track-a.md` and `~/Projects/personal/clico/terminal-lab.md` sequentially from `~/Projects/personal/clico/`.
  2. Invoke `implement-clico` starting at `A0.1` inside `~/Projects/personal/clico/clico/`.
