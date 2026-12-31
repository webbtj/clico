<?php

declare(strict_types=1);

$env = static fn (string $k): string => ($v = getenv($k)) === false ? '(unset)' : ($v === '' ? '(empty)' : $v);
echo "=== Clico Manual Environment Smoke Probe ===\n";
echo 'PHP:        ' . PHP_VERSION . ' (' . PHP_SAPI . ")\n";
echo 'OS:         ' . PHP_OS_FAMILY . ' / ' . php_uname('s') . ' ' . php_uname('m') . "\n";
echo 'CWD:        ' . (getcwd() ?: '(unknown)') . "\n";
echo 'mbstring:   ' . (extension_loaded('mbstring') ? 'loaded' : 'absent') . "\n";
echo 'TERM:       ' . $env('TERM') . " | NO_COLOR: " . $env('NO_COLOR') . "\n";
echo "Braille:    ⠋ ⠙ ⠹ ⠸ ⠼ ⠴ ⠦ ⠧ ⠇ ⠏\n";
echo "Box:        ┌─┬─┐ │ ├─┼─┤ └─┴─┘\n";
echo "Bar:        ████████░░░░░░░░ 50%\n";
