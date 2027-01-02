# Clico

A **zero-runtime-dependency, cross-platform PHP 8.3+ CLI output, prompt, animation, and TUI library** (`Webbtj\Clico\`).

Clico v2 is designed to run cleanly across macOS, Linux, and Windows (Windows Terminal, PowerShell, `cmd.exe`, and legacy `conhost.exe`) with predictable fallbacks when color, Unicode, TTY, or raw-mode capabilities are missing.

**Status:** Early v2 preparation (`v2-prep`). Legacy v1 is preserved at Git tag `v1.0.0`.

## Design Principles

- **Zero runtime dependencies:** `"require": { "php": "^8.3" }` only. PHPUnit and PHPStan live strictly in `require-dev`.
- **Pure-PHP terminal width (no `ext-mbstring`):** Deterministic East Asian Width and zero-width/ZWJ table with an ASCII fast path.
- **Explicit, typed APIs first:** Avoid magic `__call()` and hidden string DSLs. Shorthand helpers are opt-in, and explicit props always override shorthand.
- **Predictable cross-platform fallbacks:** Automatic `NO_COLOR`, `FORCE_COLOR`, `TERM=dumb`, non-TTY, legacy non-VT100, and ASCII-only degradation.
- **Out of scope:** No `argv`/flag parsing or shell autocompletion.

## Requirements

- PHP `^8.3`
- No required extensions (`ext-pcntl`, `ext-ffi`, and `ext-mbstring` are optional/suggested only)

## Installation

```bash
composer require webbtj/clico
```

## Verification

```bash
composer validate --strict
vendor/bin/phpstan analyse          # Level 8+
vendor/bin/phpunit                  # Unit tests
php tests/e2e/run.php               # Real-PTY E2E tests (requires tui-test)
```

## Roadmap

### Track Overview

| Track | Phases | Focus | Status |
| --- | --- | --- | --- |
| **Track A** | Phases 0–4 | Core architecture, line prompts, animations & cross-platform CI | In progress |
| **Track B** | Phases 5–10 | Themes, layout, raw-mode prompts, TUI widgets & syntax highlighting | Planned |

### Track A — Core & Cross-Platform Baseline

#### [x] Phase 0 — Repo Hygiene & v2 Baseline
- [x] Tag legacy v1 state as `v1.0.0` and branch `v2-prep`
- [x] Remove generated static phpDoc HTML/CSS assets (if present), confirm sole authorship, and verify MIT `LICENSE`
- [x] Modernize `composer.json` (`"php": "^8.3"`, zero runtime dependencies), `phpstan.neon` (level 8+), and `phpunit.xml.dist`
- [x] Publish `README.md` roadmap and open Track B milestones as GitHub Issues
- [x] **Exit gate:** `composer validate --strict`, PHPStan level 8+, and PHPUnit 12 pass on PHP 8.3

#### [x] Phase 1 — Layered Core, Capabilities & Width
- [x] Define `OutputInterface`, `InputInterface`, and `Renderable` contracts
- [x] Implement `StreamOutput`, `StreamInput`, `BufferedOutput`, and `BufferedInput`
- [x] Add `ColorDepth`, `OutputTarget`, and `Verbosity` enums
- [x] Implement `Capabilities` with precedence rules and deterministic test env overrides
- [x] Implement pure-PHP `UnicodeWidth` (no `ext-mbstring`) and `AnsiString` (`strip`, `width`, `wrap`, `pad`, `truncate`)
- [x] Implement immutable `Color`, `Style`, and `AnsiRenderer` with `ColorDepth` downgrades
- [x] Wire thin typed `Clico` facade (no magic `__call`) and pass Phase 1 unit + Alpine checks

#### [x] Phase 2 — Line-Based Ask Prompt
- [x] `Components/Ask.php` and `$clico->ask(...)` facade shortcut using `fgets()` behind `InputInterface`
- [x] Numbered choices returning 0-based `int` index and `allowCustom` free text returning `string`
- [x] CRLF normalization, validation retry loop, defaults, EOF/non-TTY behavior, and `$timeoutSeconds` hook
- [x] **Exit gate:** `BufferedInput` tests cover text, choices, numeric precedence, retries, CRLF, defaults, and EOF/non-TTY

#### [x] Phase 3 — CursorGuard, LiveLine, ProgressBar & Spinner
- [x] `CursorGuard`: `\033[?25l` / `\033[?25h` cleanup in `finally`, shutdown handler, `SIGINT` / Windows ctrl handler, double-restore guard
- [x] `LiveLine`: VT100 `\r\033[2K`, legacy `\r` right-padded spaces, non-TTY fallback, `hrtime(true)` throttling, `width() - 1` truncation
- [x] `ProgressBar`: `advance()`, `setCurrent()`, `finish()`, Unicode/ASCII bars, non-TTY milestone lines
- [x] `Spinner`: Braille + ASCII defaults, custom frames/speeds, validation, 20 ms clamp, `tick()`, optional `pcntl_fork()` `spin()`
- [x] **Exit gate:** Unit tests cover fallback modes, narrow truncation, validation errors, speed clamping, and cursor restoration

#### [ ] Phase 4 — Real-PTY E2E (`tui-test`) & Cross-Platform CI
- [x] Add runnable PTY fixtures in `tests/fixtures/`
- [x] Add `tui-test` suite verifying real-PTY output and cursor restoration
- [ ] Add GitHub Actions workflow (`ubuntu-latest`, `macos-latest`, `windows-latest` × PHP `8.3`–`8.5`, optional `8.6`) with trace & SVG screenshot artifact uploads
- [ ] **Exit gate:** Cross-platform CI green and Track A release baseline verified

### Track B — Rich Components & Interactive TUI

#### [ ] Phase 5 — Themes, Optional TagParser, Callouts & Verbosity
- [ ] `Theme`, `DefaultTheme`, `MinimalTheme`, and `HighContrastTheme`
- [ ] Typed `Span` primary API plus opt-in stack-based `TagParser` (`\<tag>` escaping)
- [ ] Full `Verbosity::Silent(-2)..Debug(3)` and `OutputTarget::Auto` `STDERR` routing
- [ ] Semantic callouts and OSC-8 hyperlinks with plain-text fallback

#### [ ] Phase 6 — Flow Layout, Box, Table, Widgets & ProgressBar Ergonomics
- [ ] Layout value objects (`BorderStyle`, `BorderChars`, `Padding`, `Alignment`, `Overflow`, `Row`, `Column`)
- [ ] Flow-layout `Box` component
- [ ] ANSI-aware static `Table` with column-width solver
- [ ] Static widgets (`Sparkline`, `BarChart`, counters, gauges)
- [ ] `ProgressBar` ergonomics (`iterate()`, `$resumeAt`, `ProgressSnapshot` callable primary + opt-in `ProgressFormat::template()`)

#### [ ] Phase 7 — Inline Multi-Line Region
- [ ] Stacked scrollback regions without alternate screen buffer
- [ ] Atomic multi-line clearing/redrawing and `pauseAll()` / `resumeAll()`

#### [ ] Phase 8 — Raw-Mode Prompts, Password, Form Wizard & Unified Timeouts
- [ ] `RawTerminalDriverInterface`, `Key`, `KeyDecoder`, `SttyDriver`, Windows driver/polling shim, and `BufferedKeyDriver`
- [ ] Raw-mode prompts (`Select`, `Search`, `MultiSelect`, `Confirm`, `Number`, `Textarea`, `Autocomplete` / `FilePath`)
- [ ] `Password` masked input (throws `MaskedInputUnavailableException` if echo cannot be hidden)
- [ ] `Form` wizard (default `backKeys: [Key::Escape]`) and unified input timeouts

#### [ ] Phase 9 — Positioned TUI (`Block`, `Tabs`, `Menus`, `SelectableTable`)
- [ ] Alternate screen opt-in on `CursorGuard` + `Position`, `Size`, `VerticalAlignment`
- [ ] Positioned `Block`, `Size`, `Row`/`Column`, dirty-line diff renderer
- [ ] Live dashboard widgets & `SelectableTable`
- [ ] `Tabs` with numbered-choice fallback
- [ ] `Menu` & `MenuItem` (`shortcut:` explicit primary, `parseMnemonics: true` / `fromLabel('&File')` opt-in)
- [ ] Terminal resize handling (`SIGWINCH` + polling fallback) and optional SGR mouse layer

#### [ ] Phase 10 — Pluggable Syntax Highlighting
- [ ] `HighlighterInterface` and base token state machine mapped to `Theme` tokens
- [ ] **10a:** PHP (`PhpToken::tokenize()`), JSON, Bash, YAML, SQL
- [ ] **10b:** HTML, JavaScript, TypeScript
- [ ] **10c:** Python, Rust, Go, C, C++, C#

## License

MIT — see [LICENSE](LICENSE).
