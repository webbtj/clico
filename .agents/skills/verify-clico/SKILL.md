---
name: verify-clico
description: Run Clico's full verification ladder (Composer validation, PHPStan level 8+, PHPUnit 12, PHP 8.4/8.5 spot checks, Alpine no-mbstring check, tui-test, and invariant scans). Use after changing src/, tests/, or toolchain configs.
---

# Verify Clico

## 1. Resolve PHP 8.3+ Binary

```bash
PHP_BIN="$(command -v php || true)"
if [ -x /opt/homebrew/opt/php@8.3/bin/php ]; then
  PHP_BIN="/opt/homebrew/opt/php@8.3/bin/php"
fi
"$PHP_BIN" -v | head -n 1
```

## 2. Run the Verification Ladder

1. `composer validate --strict` (confirm `"require"` contains only `"php": "^8.3"`)
2. `vendor/bin/phpstan analyse --memory-limit=512M`
3. `vendor/bin/phpunit` (plus `/opt/homebrew/opt/php@8.4/bin/php` and `/opt/homebrew/opt/php@8.5/bin/php` spot checks when applicable)
4. Alpine no-`mbstring` check:
   ```bash
   docker run --rm -e TMPDIR=/app/.local-lab/tmp -v "$PWD:/app" -w /app php:8.3-cli-alpine sh -c \
     'php -m | grep -qi mbstring && echo "WARNING: mbstring loaded" || echo "OK: No mbstring"; php vendor/bin/phpunit'
   ```
5. `command -v tui-test && tui-test || echo "SKIPPED: tui-test not installed"`
6. Invariant scans: `declare(strict_types=1);`, no direct I/O outside `Support/Stream*`, no `mb_*` width calls, public repo hygiene.
