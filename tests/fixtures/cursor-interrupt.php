<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use Webbtj\Clico\Clico;
use Webbtj\Clico\Support\CursorGuard;
use Webbtj\Clico\Support\OutputTarget;

$clico = new Clico(target: OutputTarget::Stdout);
$guard = new CursorGuard($clico->output(), $clico->capabilities());

$guard->hide();
$clico->writeln('INTERRUPT_READY');

for (;;) {
    usleep(100_000);
}
