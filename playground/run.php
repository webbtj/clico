<?php

declare(strict_types=1);

$files = glob(__DIR__ . '/*.php') ?: [];
$scripts = array_values(array_filter(array_map('basename', $files), static fn (string $f): bool => $f !== 'run.php'));
sort($scripts);
if ($scripts === []) {
    fwrite(STDERR, "No manual test scripts found.\n");
    exit(1);
}
$target = $argv[1] ?? $scripts[0];
$script = str_ends_with($target, '.php') ? $target : $target . '.php';
passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/' . $script), $code);
exit($code);
