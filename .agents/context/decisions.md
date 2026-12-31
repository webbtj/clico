# Clico v2 Locked Decisions Log

All entries below are settled project decisions. Do not silently contradict them; propose a change first if trade-offs shift.

## Platform, Dependencies & Baseline
- **PHP version floor:** `"php": "^8.3"` (strictly `declare(strict_types=1);`). Legacy v1 is preserved at Git tag `v1.0.0`; active work happens on branch `v2-prep`.
- **Zero runtime dependencies:** Only `require-dev` tools (`phpunit/phpunit: ^12.0`, `phpstan/phpstan: ^2.4` at level 8+). PHPUnit 12 bugfix window runs through Feb 5, 2027 (PHPUnit 13 requires PHP 8.4).
- **Unicode width (no `ext-mbstring`):** Single deterministic pure-PHP `UnicodeWidth` range table with an ASCII fast path (strings with all bytes `< 0x80` return `strlen()`). Never mix `mb_strwidth()` with a pure-PHP fallback (avoids silent width drift). `ext-mbstring` may only appear under `"suggest"` if non-UTF-8 encoding conversion is ever added later.
- **Explicit non-goal:** No `argv`/flag parsing or shell autocompletion. Keep Clico focused on terminal I/O, styling, prompts, animations, and layout.
- **Privacy & repo hygiene:** Keep work strictly on personal hardware/accounts (`webbtj/clico`, MIT license). Avoid Freebuff on confidential or client/third-party work due to Freebuff's ad/training data terms; fine on public `clico`.
- **Legacy v1 source:** v1 classes (`Text`, `Table`, `Row`, `Column`) stay only at tag `v1.0.0` and are not carried into v2. `src/` starts empty for Phase 1, with a Phase 0 strict-typed baseline test under `tests/`.

## API Design Philosophy (Explicit-First, Opt-In Shorthand)
- Prefer explicit, typed, IDE- and docblock-friendly APIs over magic methods or "cute" string syntax users must look up in a README.
- Shorthand helpers are strictly **opt-in**, and **explicit props always override shorthand** when both are supplied:

| Feature | Explicit Primary API | Opt-In Shorthand | Override Rule |
| --- | --- | --- | --- |
| Inline styling (Phase 5) | `Span::text('fail')->bold()->fg(Color::Red)` | `TagParser::parse(...)` | Plain string calls never parse `<tags>` |
| Progress format (Phase 6) | `format: fn (ProgressSnapshot $s): string => ...` (plus `ProgressFormat::compact()` / `detailed()`) | `ProgressFormat::template('%bar% %percent%')` | Passing a callable overrides any template string |
| Menu shortcuts (Phase 9) | `new MenuItem(label: 'File', shortcut: 'f', ...)` | `parseMnemonics: true` or `MenuItem::fromLabel('&File', ...)` | Explicit `shortcut:` overrides `&` markers; duplicate *resolved* shortcuts throw `InvalidArgumentException` |

## Streams, Verbosity & Fallbacks
- **Output target & `STDERR` routing:** Typed `OutputTarget` enum (`Auto`, `Stdout`, `Stderr`). Default `Auto` routes prompts, progress bars, and spinners to `STDERR` whenever `STDOUT` is piped. Explicit `Stdout` or `Stderr` overrides pipe detection.
- **Verbosity tiers:** Numeric backed enum `Verbosity`: `Silent = -2`, `Quiet = -1`, `Normal = 0`, `Verbose = 1`, `VeryVerbose = 2`, `Debug = 3`.
- **Redraw modes (`LiveLine`):**
  1. VT100 interactive: `\r\033[2K` + frame truncated to `width() - 1`.
  2. Legacy non-VT100 interactive TTY: `\r` + right-padded spaces up to previous visible frame width (no `\033[2K`).
  3. Non-TTY / piped / `TERM=dumb`: skip `\r` redraws; print start/final lines (and periodic milestone lines for `ProgressBar`).
- **Alternate screen buffer (`\033[?1049h` / `\033[?1049l`):** Default **on** for positioned/full-screen TUI views (`Block`, `Tabs`, full-screen `Menus`), with explicit `useAltScreen: false` opt-out. Flow components always stay inline.

## Prompts, Animations & Input
- **`Ask` (Phase 2):** Uses `fgets()` behind `InputInterface` with `rtrim($line, "\r\n")`. Valid 1-based choice number returns 0-based `int` index; free text returns `string`. Choice index wins on numeric input matching a valid option.
- **Spinners (Phase 3):** Default Braille (`⠋⠙⠹⠸⠼⠴⠦⠧⠇⠏`, ~80 ms) + ASCII (`| / - \`, ~120–160 ms). Throw on empty frame arrays, mismatched widths, or speeds `<= 0` ms. Clamp positive speeds `< 20` ms up to `20` ms. Portable `tick()`; optional Unix `pcntl_fork()` `spin()`.
- **Input timeouts (Phase 2 hook, Phase 8 full):** Unix `stream_select()`; Windows tries `ext-ffi` polling shim first, falling back to `proc_open()`.
- **`Password` masked input (Phase 8):** Throws `MaskedInputUnavailableException` if echo cannot be hidden.
- **`Textarea` & `Form` (Phase 8):** `Textarea` default `SubmitMode::DoubleEnter`; `Form` default `backKeys: [Key::Escape]`.

## Layout, TUI & Syntax Highlighting
- **`Box`, `Block` & `Table`:** Share `BorderStyle`, `Padding`, `Alignment`, `VerticalAlignment`, `Overflow`, and `Position::flow()` / `Position::absolute($x, $y)`.
- **Syntax highlighting (`code()`):** Token-level state-machine highlighters mapped to `Theme` tokens: 10a (`PHP`, `JSON`, `Bash`, `YAML`, `SQL`), 10b (`HTML`, `JavaScript`, `TypeScript`), 10c (`Python`, `Rust`, `Go`, `C`, `C++`, `C#`).

## Git, Public Roadmap & Commit Conventions (Locked)
- **Public roadmap location:** Lives inside `README.md` under `## Roadmap` (Track A: Phases 0–4; Track B: Phases 5–10).
- **Workflow skills:** `implement-clico`, `verify-clico`, `commit-clico` (Conventional Commits 1.0.0 + `README.md` sync), `push-clico`.

## Local Dev Environment & Declarative Provisioning (Locked)
- **Project directory layout:**
  - Outer project folder: **`~/Projects/personal/clico/`** — holds `pre-track-a.md` and `terminal-lab.md` outside Git tracking and guest mounts.
  - Cloned Git repository: **`~/Projects/personal/clico/clico/`**.
- **Three-tier isolation layout:**
  - **Tier 1 (`~/Projects/personal/clico/clico/.local-lab/`, gitignored):** Shell state/histories/sockets, `COMPOSER_HOME`, `COMPOSER_CACHE_DIR`, `NPM_CONFIG_CACHE`, repo-local `npm` prefix (`freebuff` under `.local-lab/npm/bin`), and `TMPDIR`.
  - **Tier 2 (`~/clico-lab/`, outside repo & guest mounts):** `backups/`.
  - **Tier 3 (standard macOS paths + `make lab-teardown`):** Homebrew `/opt/homebrew` (keg-only PHP 8.3–8.5 + `direnv`), `/Applications`, `~/.orbstack` / `~/OrbStack`, PowerShell 7 `osx-arm64.pkg`.
- **Freebuff CLI:** Installed locally inside `.local-lab/npm` via `npm install -g --prefix "$PWD/.local-lab/npm" freebuff`.
- **OrbStack:** Approved to upgrade to **v2.3.1** (macOS 15+, `.app` backup to `~/clico-lab/backups/`). Cloud-init machines: `clico-ubuntu` and `clico-fedora`.
- **Windows / ConPTY verification (no local VM):** Official Windows/ConPTY checks run in GitHub Actions `windows-latest` CI, where `microsoft/tui-test` bundles ConPTY and uploads trace & SVG screenshot artifacts for visual inspection (`tui-test --session <name> screenshot -o <file>.svg`). Locally on macOS, rely on `CLICO_FORCE_LEGACY_CONSOLE=1`, `CLICO_ASCII_ONLY=1`, `NO_COLOR=1`, `TERM=dumb`, `make term-terminal`, `make shell-pwsh`, and CRLF `BufferedInput` tests.
- **Terminals & shells:** `wezterm@nightly`, PowerShell 7 (`pwsh`) via Microsoft's signed `osx-arm64.pkg`, `Terminal.app` plain system font.
