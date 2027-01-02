# Clico v2 — Detailed Implementation Roadmap & Task Specs

Paired with the public `## Roadmap` section in `README.md`. Execute **one** item at a time using `.agents/skills/implement-clico/SKILL.md`.

**Test-layer shorthand used on every item below:**
- **Static:** `composer validate --strict`, `vendor/bin/phpstan analyse --memory-limit=512M` (level 8+, `phpVersion: 80300`), `declare(strict_types=1);`, I/O isolation scan (no `echo`/`fwrite`/`fgets`/`getenv()` in `Style/`, `Theme/`, `Layout/`, `Components/`), no `mb_*` width calls, no private/internal notes or confidential references in public files.
- **L1 (Unit):** PHPUnit 12 (`vendor/bin/phpunit` on PHP 8.3; plus spot checks on `/opt/homebrew/opt/php@8.4/bin/php` and `/opt/homebrew/opt/php@8.5/bin/php` where noted).
- **L2 (Fallback/Alpine):** Deterministic overrides (`CLICO_FORCE_LEGACY_CONSOLE=1`, `CLICO_ASCII_ONLY=1`, `NO_COLOR=1`, `TERM=dumb`, piped `| cat`) and/or ephemeral `php:8.3-cli-alpine` container confirming `ext-mbstring` is absent.
- **L3 (PTY E2E):** Standalone `microsoft/tui-test` CLI against `tests/fixtures/*.php`. Items in Phases 0–3 mark L3 as `DEFERRED (Phase 4)` until `A4.1`–`A4.2` land; items in Phase 4+ require L3 immediately.
- **L4 (CI / Manual):** GitHub Actions matrix (`ubuntu-latest`, `macos-latest`, `windows-latest` × PHP 8.3–8.5, optional experimental 8.6) with `tui-test` trace & SVG screenshot artifacts, and/or manual terminal checks (`Terminal.app`, OrbStack GUI terminals). Windows/ConPTY runs on `windows-latest` CI.

> **Dependency order note:** Implement **`A1.3`** enums and **`A1.4`** `Capabilities` before or alongside **`A1.1`** contracts so interfaces import real types (`ColorDepth`, `Verbosity`, `Capabilities`) without stubs.

---

## Status Summary

| Track | Phase | Focus | Status |
| --- | --- | --- | --- |
| Track A | Phase 0 | Repo Hygiene & v2 Baseline (`A0.1`–`A0.5`) | Complete (`A0.1`–`A0.5`) |
| Track A | Phase 1 | Layered Core, Capabilities & Width (`A1.1`–`A1.7`) | Complete (`A1.1`–`A1.7`) |
| Track A | Phase 2 | Line-Based `Ask` Prompt (`A2.1`–`A2.4`) | Complete (`A2.1`–`A2.4`) |
| Track A | Phase 3 | `CursorGuard`, `LiveLine`, `ProgressBar` & `Spinner` (`A3.1`–`A3.5`) | Complete (`A3.1`–`A3.5`) |
| Track A | Phase 4 | `tui-test` E2E & Cross-Platform CI (`A4.1`–`A4.4`; Windows/ConPTY on `windows-latest` CI) | In progress (`A4.1`–`A4.3` complete) |
| Track B | Phase 5 | Themes, `Span`/`TagParser`, Callouts & Verbosity (`B5.1`–`B5.4`) | Planned |
| Track B | Phase 6 | Flow Layout, `Box`, `Table`, Widgets & `ProgressBar` Ergonomics (`B6.1`–`B6.5`) | Planned |
| Track B | Phase 7 | Inline Multi-Line `Region` (`B7.1`–`B7.2`) | Planned |
| Track B | Phase 8 | Raw-Mode Prompts, `Password`, `Form` & Timeouts (`B8.1`–`B8.4`) | Planned |
| Track B | Phase 9 | Positioned TUI: `Block`, `Tabs`, `Menus`, `SelectableTable` (`B9.1`–`B9.6`) | Planned |
| Track B | Phase 10 | Pluggable Syntax Highlighting (`B10.1`–`B10.4`) | Planned |

---

## Track A — Core & Cross-Platform Baseline

### Phase 0 — Repo Hygiene & v2 Baseline
- [x] **A0.1** — Preserve v1 baseline at tag `v1.0.0` and develop v2 on branch `v2-prep`. Completion notes (2026-12-31): tag `v1.0.0` points at `69b1c06` (same as `origin/master`); branch `v2-prep` tracks `origin/v2-prep`. The tag is local only until separately approved for push.
- [x] **A0.2** — Remove generated static phpDoc HTML/CSS assets (if present), confirm sole authorship, and verify MIT `LICENSE`. Completion notes (2026-12-31): removed the generated phpDocumentor `docs/` tree (415 tracked files); Git history shows one author under two identities (`TJ Webb <twebb@twebb2019.local>` for v1 commits, `webbtj <webb.tj@gmail.com>` for v2 commits); replaced the GPL-3.0 `license` file with an MIT `LICENSE` matching `composer.json` and `README.md`.
- [x] **A0.3** — Modernize `composer.json` (`"php": "^8.3"`, zero runtime dependencies), `phpstan.neon` (level 8+, `phpVersion: 80300`), and `phpunit.xml.dist`. Completion notes (2026-12-31): `composer validate --strict` passes and `composer.json` requires only `php: ^8.3`; `phpstan.neon` sets level 8 and `phpVersion: 80300`; `phpunit.xml.dist` validates against the PHPUnit 12 schema. Full PHPStan/PHPUnit execution remains part of the `A0.5` exit gate because `tests/` must exist first.
- [x] **A0.4** — Establish public `README.md` overview, requirements, and two-track roadmap. Completion notes (2026-12-31): README overview, requirements, verification commands, and two-track roadmap are published on `v2-prep`; opened public GitHub Issues #1–#6 for Track B Phases 5–10, each labeled `enhancement` with its phase checklist.
- [x] **A0.5** — **Exit gate:** `composer validate --strict`, PHPStan level 8+, and PHPUnit 12 pass on PHP 8.3. Completion notes (2026-12-31): removed legacy v1 `src/` classes (preserved at tag `v1.0.0`), kept `src/` ready for Phase 1, and added `tests/BaselineTest.php`; `composer validate --strict`, PHPStan level 8+, and PHPUnit 12 pass on PHP 8.3 (plus PHP 8.4/8.5 spot checks).

### Phase 1 — Layered Core, Capabilities & Width
- [x] **A1.1** — `OutputInterface`, `InputInterface`, and `Renderable` contracts (`Depends on: A0.5, A1.3, A1.4`). Completion notes (2026-12-31): added contracts under `src/Contracts/`. `OutputInterface` exposes `write()`, `writeln()`, `isInteractive()`, `width()`, `stream()`, and `verbosity()`; `InputInterface` exposes `readLine()` and `isInteractive()`; `Renderable` exposes `render(Capabilities $caps): string`. Contract tests verify method names, parameter types/defaults, and return types.
- [x] **A1.2** — `StreamOutput`, `StreamInput`, `BufferedOutput`, and `BufferedInput`. Completion notes (2027-01-01): added the four classes under `src/Support/`. `StreamOutput` resolves `STDOUT`/`STDERR`/`Auto` targets (explicit streams override target; `Auto` uses `STDERR` when `STDOUT` is piped), writes LF line endings, and exposes injected capabilities and verbosity. `StreamInput` wraps `STDIN` or a stream with `fgets()` and CRLF/CR/LF normalization, returning `null` at EOF. `BufferedOutput` records text with `contents()`/`clear()` and returns `null` from `stream()`. `BufferedInput` serves scripted lines with CRLF normalization, EOF, and interactive-state control. Unit tests cover writes, target resolution, capabilities, normalization, EOF, validation, and failure paths.
- [x] **A1.3** — `ColorDepth`, `OutputTarget`, and `Verbosity` enums. Completion notes (2026-12-31): added the enums under `src/Support/`; `ColorDepth` is an int-backed ordered tier (`None=0`, `Ansi16=1`, `Ansi256=2`, `TrueColor=3`), `OutputTarget` is a pure enum (`Auto`, `Stdout`, `Stderr`), and `Verbosity` uses the locked int tiers (`Silent=-2` to `Debug=3`). Unit tests cover case order, backing values, and lookup.
- [x] **A1.4** — `Capabilities` with precedence rules and deterministic test env overrides. Completion notes (2026-12-31): added `src/Support/Capabilities.php` with `detect()` and typed getters. Precedence is non-empty `NO_COLOR` → valid `FORCE_COLOR` (`0`–`3`) → TTY detection → `COLORTERM`/`TERM` (`dumb`, `256color`, `truecolor`/`24bit`) → host VT100 support; `CLICO_FORCE_LEGACY_CONSOLE=1` forces legacy console and `CLICO_ASCII_ONLY=1` disables Unicode. Width uses an explicit override, `COLUMNS`, then 80. Detection accepts injected env, TTY, width, and VT100 values for deterministic tests. Unit tests cover precedence, fallback modes, width, stream detection, and validation.
- [x] **A1.5** — Pure-PHP `UnicodeWidth` (no `ext-mbstring`) and `AnsiString` (`strip`, `width`, `wrap`, `pad`, `truncate`). Completion notes (2027-01-01): added `src/Support/UnicodeWidth.php` with a pure-PHP UTF-8 decoder, zero-width and East Asian Wide range tables, ZWJ-aware width, and an ASCII fast path, plus `src/Support/AnsiString.php` with ANSI-aware `strip()`, `width()`, `pad()`, `truncate()`, and `wrap()`. Unit tests cover wide/zero-width clusters, invalid UTF-8, ANSI stripping, alignment, truncation, and wrapping with SGR carry-over.
- [x] **A1.6** — Immutable `Color`, `Style`, and `AnsiRenderer` with `ColorDepth` downgrades. Completion notes (2027-01-01): added `src/Style/Color.php` (named ANSI-16 factories, 256-palette index, RGB/hex with palette RGB resolution), `src/Style/Style.php` (immutable foreground, background, and eight modifiers via clone-style setters), and `src/Style/AnsiRenderer.php` (SGR parameters, reset, render, and downgrades to ANSI-16/256). Named colors keep ANSI-16 codes at richer depths; indexed colors use `38;5`/`48;5` and RGB uses true color when available, with distance-based nearest-palette downgrades. Unit tests cover color factories, validation, modifier immutability, and depth rendering.
- [x] **A1.7** — Thin typed `Clico` facade (no magic `__call`) and Phase 1 unit + Alpine checks. Completion notes (2027-01-01): added `src/Clico.php` with typed constructor injection for `OutputInterface`, `InputInterface`, `Capabilities`, `Verbosity`, and `OutputTarget`; default construction uses `StreamOutput` and `StreamInput`. The facade exposes `output()`, `input()`, `capabilities()`, `verbosity()`, `isInteractive()`, and `width()`, plus fluent `write()`, `writeln()`, and `render(Renderable)` shortcuts. It has no `__call` or `__callStatic` methods. Unit tests cover injection, delegation, capability derivation, defaults, and absence of magic methods; Phase 1 unit and Alpine checks pass.

### Phase 2 — Line-Based `Ask` Prompt
- [x] **A2.1** — `Components/Ask.php` and `$clico->ask(...)` facade shortcut using `fgets()` behind `InputInterface`. Completion notes (2027-01-01): added `src/Components/Ask.php` with `Ask::ask(string $question): ?string`, which writes `"$question: "` through `OutputInterface` and reads one line through `InputInterface::readLine()` (backed by `fgets()` in `StreamInput`). Added `Clico::ask(string $question): ?string` as a typed facade shortcut. Unit tests cover prompt output, ordered reads, line normalization, EOF (`null`), interface delegation, and facade wiring.
- [x] **A2.2** — Numbered choices returning 0-based `int` index and `allowCustom` free text returning `string`. Completion notes (2027-01-01): extended `Ask::ask(string $question, array $choices = [], bool $allowCustom = false): string|int|null` and the `$clico->ask(...)` shortcut. Non-empty choices render as a numbered list; a valid 1-based number returns its 0-based index, and unmatched input returns the entered string when `allowCustom` is true. Valid choice numbers win over custom text. Invalid choices without `allowCustom` throw `InvalidArgumentException` until `A2.3` adds the retry loop, and non-string options are rejected. Unit tests cover list output, index mapping, custom text, numeric precedence, unmatched numbers, EOF, and invalid options.
- [x] **A2.3** — CRLF normalization, validation retry loop, defaults, EOF/non-TTY behavior, and `$timeoutSeconds` hook. Completion notes (2027-01-01): `Ask` and `$clico->ask(...)` now accept `$default` (`string|int|null`) and `$timeoutSeconds` (`?float`). Input lines are trimmed of trailing CR/LF, invalid interactive choices print an error and re-prompt, and invalid non-interactive choices throw `InvalidArgumentException`. Empty input and EOF/timeout return the validated default or `null`. Text prompts accept string defaults; choice prompts accept 0-based `int` defaults or string defaults with `allowCustom`. `StreamInput::readLine(?float $timeoutSeconds = null)` waits with `stream_select()` and returns `null` on timeout; positive finite timeout values are validated. Unit tests cover retries, CRLF, defaults, EOF, non-TTY behavior, timeout validation, and timed stream reads.
- [x] **A2.4** — **Exit gate:** `BufferedInput` tests cover text, choices, numeric precedence, retries, CRLF, defaults, and EOF/non-TTY. Completion notes (2027-01-01): `tests/Components/AskTest.php` covers text prompts, choices, numeric precedence with `allowCustom`, multiple interactive retries, CRLF input via `BufferedInput` and raw `InputInterface` lines, empty-line and EOF defaults, and EOF/non-TTY behavior. Full static, PHPUnit 12, and Alpine checks pass on PHP 8.3–8.5; Phase 2 is complete.

### Phase 3 — `CursorGuard`, `LiveLine`, `ProgressBar` & `Spinner`
- [x] **A3.1** — `CursorGuard` (`\033[?25l` / `\033[?25h` cleanup in `finally`, shutdown, `SIGINT` / Windows ctrl handler, double-restore guard). Completion notes (2027-01-01): added `src/Support/CursorGuard.php` with `hide()`, `restore()`, and `isHidden()`. It writes `\033[?25l` and `\033[?25h` only when the injected or derived `Capabilities` support VT100. The cursor is hidden once, restored once (double-restore guard), and restored by a shutdown handler and the `SIGINT` and Windows ctrl handlers when available. Non-interactive and legacy consoles emit no codes. Unit tests cover idempotent hide/restore, fallback modes, signal handler registration/restoration, and shutdown cleanup in a PHP subprocess.
- [x] **A3.2** — `LiveLine` (VT100 `\r\033[2K`, legacy `\r` right-padded spaces, non-TTY fallback, `hrtime(true)` throttling, `width() - 1` truncation). Completion notes (2027-01-01): added `src/Components/LiveLine.php` with `start()`, `update()`, and `finish()` plus `minIntervalMs` (default 33 ms) and an optional injected nanosecond clock defaulting to `hrtime(true)`. VT100 mode writes `\r\033[2K` before frames, legacy interactive consoles write `\r` with right-padding to the previous visible width, and non-TTY/dumb terminals print only start and final lines. Frames are ANSI-aware truncated to `width() - 1`, throttled updates are skipped, finish bypasses throttling, and multi-line frames or negative intervals throw `InvalidArgumentException`. Unit tests cover all fallback modes, truncation, ANSI preservation, throttling, idempotent finish, auto-start, and validation.
- [x] **A3.3** — `ProgressBar` (`advance()`, `setCurrent()`, `finish()`, Unicode/ASCII bars, non-TTY milestone lines). Completion notes (2027-01-01): added `src/Components/ProgressBar.php` using `LiveLine` for interactive redraws. It renders `[bar] percent% (current/total)` with an optional label, Unicode `█`/`░` or ASCII `#`/`-` bars, and `advance()`, `setCurrent()`, and idempotent `finish()`. Non-TTY fallback prints start line, milestone lines at `milestoneStep` (default 10%), and the final line. Total, bar width, milestone step, advance step, and current value are validated; updates after finish throw `LogicException`. Unit tests cover VT100, legacy, non-TTY milestones, ASCII bars, labels, clamping, idempotent finish, and validation.
- [x] **A3.4** — `Spinner` (Braille + ASCII defaults, custom frames/speeds, validation, 20 ms clamp, `tick()`, optional `pcntl_fork()` `spin()`). Completion notes (2027-01-01): added `src/Components/Spinner.php` with Braille (80 ms) or ASCII (120 ms) defaults selected from `Capabilities`, custom frames/speed, and validation for empty/non-string/multi-line/mismatched-width frames, multi-line messages, and speeds `<= 0` ms. Positive speeds below 20 ms clamp to 20 ms. `tick()` advances and redraws through `LiveLine` at explicit pace, while hiding/restoring the cursor through `CursorGuard`; `finish()` is idempotent. `spin(callable $work, ?string $finalMessage = null)` forks a child to animate when `pcntl_fork()`/`posix_kill()` are available and interactive, and falls back to synchronous work between start and final lines otherwise. Unit tests cover defaults, frame cycling, legacy/non-TTY fallbacks, clamping, spin success/exception cleanup, idempotency, and validation.
- [x] **A3.5** — **Exit gate:** Unit tests cover fallback modes, narrow truncation, validation errors, speed clamping, and cursor restoration. Completion notes (2027-01-01): added ProgressBar and Spinner narrow-terminal truncation tests plus Spinner clamp boundary coverage (20 ms stays 20 ms, 21 ms stays 21 ms). Existing tests cover VT100, legacy, dumb/non-TTY fallbacks, validation errors across LiveLine/ProgressBar/Spinner, speed clamping, and cursor restoration through CursorGuard and Spinner. Full static, PHPUnit 12, and Alpine checks pass; Phase 3 is complete.

### Phase 4 — Real-PTY E2E (`tui-test`) & Cross-Platform CI
- [x] **A4.1** — Runnable PTY fixtures in `tests/fixtures/`. Completion notes (2027-01-01): added `style.php`, `capabilities.php`, `ask.php`, `live-line.php`, `progress.php`, `spinner.php`, and `cursor-interrupt.php`, plus `tests/fixtures/README.md`. Fixtures use `Clico` with `OutputTarget::Stdout` so PTY and piped runs capture output consistently. They cover style/color output, capability fallbacks (`NO_COLOR`, legacy, ASCII, piped), interactive prompts, narrow redraws, progress/spinner completion, and Ctrl+C cursor restoration.
- [x] **A4.2** — `tui-test` suite verifying real-PTY output and cursor restoration, including `windows-latest` CI with `tui-test` trace & SVG screenshot artifacts. Completion notes (2027-01-01): added `tests/e2e/run.php` with a cross-platform PHP runner and `tests/e2e/README.md`. The suite runs fixtures at 40x12 with `COLUMNS=40`, checks PTY capabilities, true-color and `NO_COLOR` style cells, legacy/ASCII fallback, interactive `Ask`, narrow redraws, progress/spinner completion, piped non-TTY fallback output, and `Ctrl+C` cursor hide/restore. Each scenario writes a `tui-test` trace under `traces/<scenario>/trace/` and an SVG screenshot at `traces/<scenario>/screenshot.svg`; `TUI_TEST_BIN` and `CLICO_TUI_ARTIFACTS` override the binary and artifact root for CI.
- [x] **A4.3** — GitHub Actions workflow (`ubuntu-latest`, `macos-latest`, `windows-latest` × PHP `8.3`–`8.5`, optional `8.6`) with trace & SVG screenshot artifact uploads. Completion notes (2027-01-01): added `.github/workflows/ci.yml` with a `ubuntu-latest`, `macos-latest`, and `windows-latest` matrix for PHP `8.3`, `8.4`, and `8.5`, plus experimental `8.6` cells with `continue-on-error`. Each job installs Composer dependencies, runs `composer validate --strict`, PHPStan, PHPUnit, installs pinned `tui-test` `0.1.2`, runs `php tests/e2e/run.php`, and uploads `traces/` as a per-matrix artifact even on failure. Uses `actions/checkout@v7`, `shivammathur/setup-php@v2`, and `actions/upload-artifact@v4`.
- **A4.4** — **Exit gate:** Cross-platform CI green (including `windows-latest` ConPTY with trace & SVG screenshot artifacts) and Track A release baseline verified.

---

## Track B — Rich Components & Interactive TUI

### Phase 5 — Themes, Optional `TagParser`, Callouts & Verbosity (`B5.1`–`B5.4`)
- **B5.1** — `Theme`, `DefaultTheme`, `MinimalTheme`, `HighContrastTheme`.
- **B5.2** — Typed `Span` primary API + opt-in stack-based `TagParser` (`\<tag>` escaping).
- **B5.3** — Full `Verbosity::Silent(-2)..Debug(3)` and `OutputTarget::Auto` `STDERR` routing.
- **B5.4** — Semantic callouts & OSC-8 hyperlinks with plain-text fallback.

### Phase 6 — Flow Layout, `Box`, `Table`, Widgets & `ProgressBar` Ergonomics (`B6.1`–`B6.5`)
- **B6.1** — Layout value objects (`BorderStyle`, `BorderChars`, `Padding`, `Alignment`, `Overflow`, `Row`, `Column`).
- **B6.2** — Flow-layout `Box` component.
- **B6.3** — ANSI-aware static `Table` with column-width solver.
- **B6.4** — Static widgets (`Sparkline`, `BarChart`, counters, gauges).
- **B6.5** — `ProgressBar` ergonomics (`iterate()`, `$resumeAt`, `ProgressSnapshot` callable primary + opt-in `ProgressFormat::template()`).

### Phase 7 — Inline Multi-Line `Region` (`B7.1`–`B7.2`)
- **B7.1** — Stacked scrollback `Region` without alternate screen buffer.
- **B7.2** — Atomic multi-line clearing/redrawing and `pauseAll()` / `resumeAll()`.

### Phase 8 — Raw-Mode Prompts, `Password`, `Form` Wizard & Unified Timeouts (`B8.1`–`B8.4`)
- **B8.1** — `RawTerminalDriverInterface`, `Key`, `KeyDecoder`, `SttyDriver`, Windows driver/polling shim (verified on `windows-latest` CI via `tui-test` trace & SVG screenshot artifacts), `BufferedKeyDriver`.
- **B8.2** — Raw-mode prompts (`Select`, `Search`, `MultiSelect`, `Confirm`, `Number`, `Textarea`, `Autocomplete` / `FilePath`).
- **B8.3** — `Password` masked input (throws `MaskedInputUnavailableException` if echo cannot be hidden; verified on `windows-latest` CI via `tui-test` trace & SVG screenshot artifacts).
- **B8.4** — `Form` wizard (default `backKeys: [Key::Escape]`) and unified input timeouts.

### Phase 9 — Positioned TUI (`B9.1`–`B9.6`)
- **B9.1** — Alternate screen opt-in on `CursorGuard` + `Position`, `Size`, `VerticalAlignment`.
- **B9.2** — Positioned `Block`, `Size`, `Row`/`Column`, dirty-line diff renderer.
- **B9.3** — Live dashboard widgets & `SelectableTable`.
- **B9.4** — `Tabs` with numbered-choice fallback.
- **B9.5** — `Menu` & `MenuItem` (`shortcut:` explicit primary, `parseMnemonics: true` / `fromLabel('&File')` opt-in).
- **B9.6** — Terminal resize handling (`SIGWINCH` + polling fallback) and optional SGR mouse layer.

### Phase 10 — Pluggable Syntax Highlighting (`B10.1`–`B10.4`)
- **B10.1** — `HighlighterInterface` + base token state machine mapped to `Theme` tokens.
- **B10.2** — 10a: `PHP`, `JSON`, `Bash`, `YAML`, `SQL`.
- **B10.3** — 10b: `HTML`, `JavaScript`, `TypeScript`.
- **B10.4** — 10c: `Python`, `Rust`, `Go`, `C`, `C++`, `C#`.

---

## Downstream Adjustments Log

| Date | Source Item | Affected ID(s) | Adjustment Made |
| --- | --- | --- | --- |
| 2026-12-30 | Local Lab / Dev Environment | `A4.1`–`A4.4`, `B8.1`, `B8.3`, L4 shorthand | Dropped the local UTM Windows VM setup; Windows/ConPTY verification now runs on GitHub Actions `windows-latest` CI with `tui-test` trace & SVG screenshot artifacts. |
| 2026-12-31 | A0.4 | `B5.1`–`B10.4` | Opened tracking issues #1–#6 for Track B Phases 5–10; each issue carries its phase checklist. |
| 2026-12-31 | A0.5 | `A1.1`–`A1.7` | Removed legacy v1 `src/` (preserved at tag `v1.0.0`) and added a baseline test; Phase 0 exit gate passes, unblocking Phase 1. |
| 2026-12-31 | A1.3 | `A1.1`, `A1.2`, `A1.4`, `A1.6`, `B5.3` | Added `ColorDepth` (int tiers 0–3), `OutputTarget` (pure enum), and `Verbosity` (locked int tiers -2–3) under `src/Support/`; `A1.3` is complete, unblocking `A1.4` and clearing the enum dependency for `A1.1`. |
| 2026-12-31 | A1.4 | `A1.1`, `A1.2`, `A1.6`, `A1.7`, `A3.2`–`A3.4` | Added `Capabilities::detect()` with env/stream/TTY/width/VT100 overrides and precedence; `A1.4` is complete, unblocking `A1.1`. |
| 2026-12-31 | A1.1 | `A1.2`, `A1.7`, `A2.1`–`A2.4`, `A3.1`–`A3.4`, `B5.1`–`B10.4` | Defined `OutputInterface`, `InputInterface`, and `Renderable` under `src/Contracts/`; `A1.1` is complete, unblocking `A1.2`. |
| 2027-01-01 | A1.2 | `A1.5`, `A1.6`, `A1.7`, `A2.1`–`A2.4`, `A3.1`–`A3.5`, `B5.3` | Added `StreamOutput`, `StreamInput`, `BufferedOutput`, and `BufferedInput` under `src/Support/`; `A1.2` is complete, unblocking `A1.5`–`A1.7` and Phase 2 input tests. |
| 2027-01-01 | A1.5 | `A1.6`, `A1.7`, `A2.1`–`A2.4`, `A3.2`–`A3.5`, `B6.2`, `B6.3` | Added `UnicodeWidth` and `AnsiString` under `src/Support/`; `A1.5` is complete, giving all later layout and live-redraw items a single width and ANSI-aware text source. |
| 2027-01-01 | A1.6 | `A1.7`, `A2.1`–`A2.4`, `A3.2`, `A3.4`, `B5.1`–`B5.3`, `B6.2`, `B6.3` | Added `Color`, `Style`, and `AnsiRenderer` under `src/Style/`; `A1.6` is complete, unblocking `A1.7` and giving styling components a depth-aware renderer. |
| 2027-01-01 | A1.7 | `A2.1`–`A2.4`, `A3.1`–`A3.5`, `B5.3` | Added the typed `Clico` facade with injected or stream-backed output/input, capability accessors, and fluent write/render helpers; Phase 1 is complete and `A2.1` is now the next Track A item. |
| 2027-01-01 | A2.1 | `A2.2`–`A2.4`, `B8.4` | Added `Components/Ask.php` and the `$clico->ask(...)` shortcut over `OutputInterface`/`InputInterface`; `A2.1` is complete, unblocking choice, validation, default, non-TTY, and timeout work in `A2.2`–`A2.3`. |
| 2027-01-01 | A2.2 | `A2.3`–`A2.4`, `B8.4` | Extended `Ask` and `Clico::ask()` with numbered choices, 0-based index returns, `allowCustom` text returns, and numeric precedence; `A2.2` is complete, with `A2.3` adding the invalid-choice retry loop, defaults, non-TTY/EOF behavior, and timeout hook. |
| 2027-01-01 | A2.3 | `A2.4`, `B8.4` | Added CRLF cleanup, interactive retry loop, defaults, EOF/non-TTY behavior, and `$timeoutSeconds` to `Ask`/`Clico::ask()`, plus timed `StreamInput::readLine()`; `A2.3` is complete, leaving only the phase exit-gate test sweep in `A2.4`. |
| 2027-01-01 | A2.4 | `A3.1`–`A3.5`, `B8.4` | Completed the Phase 2 exit-gate tests with extra retry and non-TTY text coverage; Phase 2 is complete and Phase 3 is the next Track A phase. |
| 2027-01-01 | A3.1 | `A3.2`–`A3.5`, `B7.1`–`B7.2`, `B9.1` | Added `CursorGuard` under `src/Support/` for ordered cursor hiding and safe restoration; `A3.1` is complete, unblocking live redraw and animation components in Phase 3 and later terminal-state work. |
| 2027-01-01 | A3.2 | `A3.3`–`A3.5`, `B7.1`–`B7.2` | Added `LiveLine` under `src/Components/` as the shared single-line redraw primitive with VT100, legacy, and non-TTY fallbacks plus `hrtime(true)` throttling; `A3.2` is complete, unblocking `ProgressBar` and `Spinner` live rendering. |
| 2027-01-01 | A3.3 | `A3.4`–`A3.5`, `B6.5` | Added `ProgressBar` under `src/Components/` on top of `LiveLine` with Unicode/ASCII bars, non-TTY milestone lines, validation, and finish handling; `A3.3` is complete, and `B6.5` can add `iterate()`, resume, and snapshot formatters. |
| 2027-01-01 | A3.4 | `A3.5`, `B7.1`–`B7.2` | Added `Spinner` under `src/Components/` with Braille/ASCII defaults, custom frames/speeds, 20 ms clamp, `LiveLine` redraws, `CursorGuard` cleanup, `tick()`, and fork-based `spin()`; `A3.4` is complete, leaving only the Phase 3 exit-gate test sweep in `A3.5`. |
| 2027-01-01 | A3.5 | `A4.1`–`A4.4`, `B6.5`, `B7.1`–`B7.2` | Added narrow-terminal truncation tests for `ProgressBar` and `Spinner` and clamp boundary coverage; Phase 3 is complete, and `A4.1` PTY fixtures are now the next Track A item. |
| 2027-01-01 | A4.2 | `A4.3`–`A4.4` | Added the `tui-test` suite runner and scenario checks with per-scenario trace and SVG screenshot artifacts; `A4.2` is complete, unblocking the GitHub Actions matrix in `A4.3`.
| 2027-01-01 | A4.3 | `A4.4` | Added `.github/workflows/ci.yml` with the 3-OS × PHP 8.3–8.5 matrix, experimental 8.6 cells, pinned `tui-test` install, and per-matrix trace/SVG artifact uploads; `A4.3` is complete, leaving the cross-platform CI green exit gate in `A4.4`. |
