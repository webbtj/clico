# Clico Real-PTY E2E Suite

`run.php` drives the fixtures in `tests/fixtures/` through the standalone `tui-test` CLI at 40x12 with `COLUMNS=40`.

```bash
php tests/e2e/run.php
```

The runner needs `tui-test` on `PATH`, or set `TUI_TEST_BIN` to the binary.
It checks:

- PTY capabilities (`interactive=yes`, `vt100=yes`, `width=40`).
- True-color style cells with `FORCE_COLOR=3`, and `NO_COLOR=1` precedence.
- Legacy and ASCII fallback modes in a real PTY.
- Interactive `Ask` text and choice input.
- Narrow `LiveLine`, `ProgressBar`, and `Spinner` redraws.
- Non-TTY piped fallback output.
- `CursorGuard` hiding and restoring the cursor on `Ctrl+C`.

Each scenario writes a `tui-test` trace and an SVG screenshot under `traces/<scenario>/`.
Set `CLICO_TUI_ARTIFACTS` to choose a different output directory.
The directory is gitignored and suitable for CI artifact upload.
