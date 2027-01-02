<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use Webbtj\Clico\Clico;
use Webbtj\Clico\Components\ProgressBar;
use Webbtj\Clico\Support\OutputTarget;

$clico = new Clico(target: OutputTarget::Stdout);
$bar = new ProgressBar(
    $clico->output(),
    total: 4,
    capabilities: $clico->capabilities(),
    label: 'PROGRESS',
    barWidth: 12,
    minIntervalMs: 0,
);

for ($step = 1; $step <= 4; $step++) {
    $bar->advance();
    usleep(50_000);
}

$bar->finish();
