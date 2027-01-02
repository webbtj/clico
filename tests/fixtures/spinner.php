<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use Webbtj\Clico\Clico;
use Webbtj\Clico\Components\Spinner;
use Webbtj\Clico\Support\OutputTarget;

$clico = new Clico(target: OutputTarget::Stdout);
$spinner = new Spinner($clico->output(), $clico->capabilities(), message: 'SPINNER');

$spinner->tick();
usleep(50_000);
$spinner->tick();
usleep(50_000);
$spinner->tick();
usleep(50_000);
$spinner->finish('SPINNER_DONE');
