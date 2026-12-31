# Clico Manual Playground

Manual, interactive PHP test scripts kept separate from `tests/` (PHPUnit) and `tests/fixtures/` (`tui-test`).

```bash
make help
make setup-lab-dirs
make list
make run SCRIPT=_smoke.php
make shell-pwsh
make shell-fish
make term-terminal
make term-ghostty
make orb-ubuntu
make orb-gui-ptyxis
make docker-alpine-dumb
make lab-teardown
```

Windows / ConPTY verification runs in GitHub Actions `windows-latest` CI
(`microsoft/tui-test` bundles ConPTY and uploads trace & SVG screenshot artifacts).
