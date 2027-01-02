<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use Webbtj\Clico\Clico;
use Webbtj\Clico\Support\OutputTarget;

$clico = new Clico(target: OutputTarget::Stdout);

$name = $clico->ask('Name', default: 'Ada');
$choice = $clico->ask('Pick one', choices: ['Red', 'Green', 'Blue'], default: 1);

$clico->writeln('ASK_NAME=' . ($name ?? '(null)'));
$clico->writeln('ASK_CHOICE=' . ($choice === null ? '(null)' : (string) $choice));
