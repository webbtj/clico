<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use Webbtj\Clico\Clico;
use Webbtj\Clico\Support\OutputTarget;

$clico = new Clico(target: OutputTarget::Stdout);
$capabilities = $clico->capabilities();

$clico->writeln('CAPABILITIES_START');
$clico->writeln('interactive=' . ($capabilities->isInteractive() ? 'yes' : 'no'));
$clico->writeln('vt100=' . ($capabilities->supportsVt100() ? 'yes' : 'no'));
$clico->writeln('legacy=' . ($capabilities->isLegacyConsole() ? 'yes' : 'no'));
$clico->writeln('unicode=' . ($capabilities->supportsUnicode() ? 'yes' : 'no'));
$clico->writeln('depth=' . $capabilities->colorDepth()->name);
$clico->writeln('width=' . $capabilities->width());
$clico->writeln('CAPABILITIES_END');
