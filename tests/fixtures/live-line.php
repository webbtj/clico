<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use Webbtj\Clico\Clico;
use Webbtj\Clico\Components\LiveLine;
use Webbtj\Clico\Support\OutputTarget;

$clico = new Clico(target: OutputTarget::Stdout);
$line = new LiveLine($clico->output(), $clico->capabilities(), minIntervalMs: 0);

$line->start('LIVE_START ' . str_repeat('=', 60));
usleep(100_000);
$line->update('LIVE_UPDATE ' . str_repeat('=', 60));
usleep(100_000);
$line->finish('LIVE_DONE');
