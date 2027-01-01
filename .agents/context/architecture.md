# Clico v2 Architecture

Pattern: **thin, fluent, explicitly typed facade (`Clico.php`) over small, decoupled, zero-dependency subsystems.**

## Target Directory Layout (`src/`)
```text
src/
├── Clico.php                        # Thin typed facade + component shortcuts (no magic __call)
├── Contracts/
│   ├── OutputInterface.php          # write(), writeln(), isInteractive(), width(), stream(), verbosity()
│   ├── InputInterface.php           # readLine() via fgets(), isInteractive()
│   ├── Renderable.php               # render(Capabilities $caps): string
│   ├── RawTerminalDriverInterface.php  # [Phase 8] Dimensions, RAII raw mode, timed key reads
│   └── HighlighterInterface.php     # [Phase 10] Pluggable token-level syntax highlighters
├── Support/
│   ├── StreamOutput.php             # STDOUT / STDERR writer (respects OutputTarget)
│   ├── StreamInput.php              # STDIN wrapper using fgets() + CRLF normalization
│   ├── BufferedOutput.php           # In-memory OutputInterface double for PHPUnit
│   ├── BufferedInput.php            # Scripted InputInterface double for PHPUnit
│   ├── Capabilities.php             # TTY, NO_COLOR, FORCE_COLOR, COLORTERM, TERM, VT100, Unicode, width
│   ├── ColorDepth.php               # Int-backed ordered tier: None=0, Ansi16=1, Ansi256=2, TrueColor=3
│   ├── OutputTarget.php             # Pure enum: Auto, Stdout, Stderr
│   ├── Verbosity.php                # Backed int enum: Silent(-2)..Debug(3)
│   ├── UnicodeWidth.php             # Pure-PHP range table (East Asian Width + zero-width/ZWJ) + ASCII fast path
│   ├── AnsiString.php               # strip(), width(), wrap(), pad(), truncate()
│   ├── CursorGuard.php              # Ordered terminal state guard (cursor, later raw mode + alt-screen)
│   └── Terminal/                    # [Phase 8] SttyDriver, WindowsDriver/FFI shim, BufferedKeyDriver
├── Input/                           # [Phase 8] Key enum, KeyDecoder (escape sequence disambiguation)
├── Style/
│   ├── Color.php                    # Named ANSI-16, 256-palette, RGB/hex value object
│   ├── Style.php                    # Immutable style definition (fg, bg, modifiers)
│   ├── AnsiRenderer.php             # Emits & downgrades escape codes per ColorDepth
│   ├── Span.php                     # [Phase 5] Composable typed inline style spans
│   └── TagParser.php                # [Phase 5] Optional opt-in stack-based <tag> parser
├── Theme/                           # [Phase 5] Theme, DefaultTheme, MinimalTheme, HighContrastTheme
├── Layout/                          # [Phase 6/9] BorderStyle, BorderChars, Padding, Alignment,
│                                    # VerticalAlignment, Overflow, Position, Size, Row, Column
├── Highlight/                       # [Phase 10] Token-level state-machine highlighters mapped to Theme tokens
└── Components/
    ├── Ask.php                      # [Phase 2] Line-based text/choice prompt (no raw mode)
    ├── LiveLine.php                 # [Phase 3] Shared single-line redraw primitive
    ├── ProgressBar.php              # [Phase 3/6] Progress bar + ProgressSnapshot formatters
    ├── Spinner.php                  # [Phase 3] Dual-config Unicode/ASCII tick + optional pcntl_fork auto-spin
    ├── Box.php                      # [Phase 6] Flow-layout bordered box
    ├── Table.php                    # [Phase 6] ANSI-aware static table with column-width solver
    ├── Region.php                   # [Phase 7] Multi-line inline scrollback region (no alt-screen)
    ├── Select.php / Search.php / MultiSelect.php / Confirm.php / Number.php
    ├── Textarea.php / Password.php / Autocomplete.php / FilePath.php / Form.php   # [Phase 8]
    ├── Block.php / Tabs.php / Menu.php / MenuItem.php / SelectableTable.php        # [Phase 9]
    └── Widgets/                     # [Phase 6 static / Phase 9 live] Sparkline, BarChart, counters, gauges
```

## Key Architectural Boundaries
- **I/O & environment isolation:** `Style/`, `Theme/`, `Layout/`, and `Components/` never read `getenv()`, call `echo`, or access `STDOUT`/`STDERR`/`STDIN` directly. Everything goes through `OutputInterface`, `InputInterface`, and `Capabilities`.
- **Immutability:** `Style` and `Theme` overrides return cloned/new instances so reusing presets never leaks state.
- **Single source of truth for width:** All wrapping, padding, truncation, and table/box borders use `AnsiString::width()` backed by pure-PHP `UnicodeWidth` (no `ext-mbstring`).
- **Terminal state safety:** `CursorGuard` (Phase 3) restores cursor visibility (`\033[?25h`) in `finally`, `register_shutdown_function`, and `SIGINT`/Windows ctrl handler, guarding against double-restore. Phase 8/9 extend it into an ordered guard covering raw mode and alternate screen (`\033[?1049l`).
- **Capability precedence (`Capabilities`):** `NO_COLOR` → `FORCE_COLOR` (`0`/`1`/`2`/`3`) → `stream_isatty()` → `COLORTERM` / `TERM` (`dumb`, `256color`, `truecolor`) → `sapi_windows_vt100_support()`. Include deterministic test env overrides (`CLICO_FORCE_LEGACY_CONSOLE=1`, `CLICO_ASCII_ONLY=1`).
- **Future PHP RFC hook:** Keep `RawTerminalDriverInterface` cleanly isolated so a future native PHP `Io\Terminal` driver (RFC targeting PHP 8.7) can slot in without rewriting prompt components.

## Three-Layer Testing Stack
1. **Unit tests (PHPUnit `^12.0`):** Pure logic via `BufferedInput`, `BufferedOutput`, and (Phase 8+) `BufferedKeyDriver`.
2. **Real-PTY E2E (`microsoft/tui-test` standalone CLI):** Drives `tests/fixtures/*.php` for color/style assertions, `NO_COLOR=1`, piped non-TTY output, narrow `40x12` redraws, and `Ctrl+C` cursor restoration.
3. **CI Matrix (GitHub Actions):** `ubuntu-latest`, `macos-latest`, `windows-latest` × PHP `8.3`, `8.4`, `8.5` (optional experimental `8.6`). Use `actions/checkout@v7` and `shivammathur/setup-php@v2`.
