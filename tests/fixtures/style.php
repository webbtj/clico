<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use Webbtj\Clico\Clico;
use Webbtj\Clico\Style\AnsiRenderer;
use Webbtj\Clico\Style\Color;
use Webbtj\Clico\Style\Style;
use Webbtj\Clico\Support\OutputTarget;

$clico = new Clico(target: OutputTarget::Stdout);
$depth = $clico->capabilities()->colorDepth();

$named = new Style(foreground: Color::red(), bold: true);
$indexed = new Style(foreground: Color::indexed(196));
$rgb = new Style(foreground: Color::rgb(12, 34, 56));

$clico->writeln('STYLE_START');
$clico->writeln('depth=' . $depth->name);
$clico->writeln('ansi16=' . AnsiRenderer::render('RED', $named, $depth));
$clico->writeln('indexed=' . AnsiRenderer::render('INDEXED', $indexed, $depth));
$clico->writeln('truecolor=' . AnsiRenderer::render('RGB', $rgb, $depth));
$clico->writeln('STYLE_END');
