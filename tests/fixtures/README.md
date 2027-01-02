# Clico PTY Fixtures

Runnable scripts for real-PTY E2E checks with `microsoft/tui-test`.
Each fixture writes through `Clico` with `OutputTarget::Stdout`, so its output is captured in both PTY and piped modes.

| Fixture | Purpose |
| --- | --- |
| `style.php` | Renders named, indexed, and RGB styles and reports the active color depth. |
| `capabilities.php` | Prints detected interactive, VT100, legacy, Unicode, color, and width values. |
| `ask.php` | Prompts for a text value and a numbered choice, then prints the results. |
| `live-line.php` | Redraws a long `LiveLine` and finishes with `LIVE_DONE`. |
| `progress.php` | Advances a labeled `ProgressBar` to 100% and finishes. |
| `spinner.php` | Ticks a `Spinner` through `CursorGuard` and finishes with `SPINNER_DONE`. |
| `cursor-interrupt.php` | Hides the cursor, prints `INTERRUPT_READY`, and waits for `Ctrl+C` cleanup. |

Run a fixture directly:

```bash
php tests/fixtures/style.php
NO_COLOR=1 php tests/fixtures/style.php
CLICO_FORCE_LEGACY_CONSOLE=1 CLICO_ASCII_ONLY=1 php tests/fixtures/capabilities.php
COLUMNS=40 php tests/fixtures/live-line.php | cat
```

`COLUMNS` overrides the detected width used by `Capabilities`.
The default fallback width is 80 columns.

Run the automated `tui-test` suite:

```bash
php tests/e2e/run.php
```

See `tests/e2e/README.md` for scenarios, environment options, and trace/SVG artifacts.

Manual `Ctrl+C` check for cursor restoration:

```bash
tui-test open --cols 40 --rows 12
tui-test run php tests/fixtures/cursor-interrupt.php
tui-test wait text "INTERRUPT_READY"
tui-test signal INT
tui-test get cursor
tui-test close
```
