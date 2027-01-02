<?php

declare(strict_types=1);

namespace Webbtj\Clico\Tests\Style;

use PHPUnit\Framework\TestCase;
use Webbtj\Clico\Style\AnsiRenderer;
use Webbtj\Clico\Style\Color;
use Webbtj\Clico\Style\Style;
use Webbtj\Clico\Support\ColorDepth;

final class AnsiRendererTest extends TestCase
{
    public function testNoneDepthEmitsNoCodes(): void
    {
        $style = (new Style())->bold()->fg(Color::red());

        self::assertSame('', AnsiRenderer::start($style, ColorDepth::None));
        self::assertSame('', AnsiRenderer::reset(ColorDepth::None));
        self::assertSame('plain', AnsiRenderer::render('plain', $style, ColorDepth::None));
    }

    public function testEmptyStyleRendersTextUnchanged(): void
    {
        $style = new Style();

        self::assertSame('', AnsiRenderer::start($style, ColorDepth::TrueColor));
        self::assertSame('text', AnsiRenderer::render('text', $style, ColorDepth::TrueColor));
    }

    public function testRendersBoldNamedColorWithReset(): void
    {
        $style = (new Style())->bold()->fg(Color::red());

        self::assertSame("\033[1;31mtext\033[0m", AnsiRenderer::render('text', $style, ColorDepth::Ansi16));
    }

    public function testEmitsAllModifiersInOrder(): void
    {
        $style = new Style(
            bold: true,
            dim: true,
            italic: true,
            underline: true,
            blink: true,
            inverse: true,
            hidden: true,
            strikethrough: true,
        );

        self::assertSame(
            ['1', '2', '3', '4', '5', '7', '8', '9'],
            AnsiRenderer::sgrParameters($style, ColorDepth::Ansi16),
        );
    }

    public function testNamedForegroundCodes(): void
    {
        self::assertSame("\033[30m", AnsiRenderer::start((new Style())->fg(Color::black()), ColorDepth::Ansi16));
        self::assertSame("\033[37m", AnsiRenderer::start((new Style())->fg(Color::white()), ColorDepth::Ansi16));
        self::assertSame("\033[90m", AnsiRenderer::start((new Style())->fg(Color::brightBlack()), ColorDepth::Ansi16));
        self::assertSame("\033[97m", AnsiRenderer::start((new Style())->fg(Color::brightWhite()), ColorDepth::Ansi16));
    }

    public function testNamedBackgroundCodes(): void
    {
        self::assertSame("\033[40m", AnsiRenderer::start((new Style())->bg(Color::black()), ColorDepth::Ansi16));
        self::assertSame("\033[47m", AnsiRenderer::start((new Style())->bg(Color::white()), ColorDepth::Ansi16));
        self::assertSame("\033[100m", AnsiRenderer::start((new Style())->bg(Color::brightBlack()), ColorDepth::Ansi16));
        self::assertSame("\033[107m", AnsiRenderer::start((new Style())->bg(Color::brightWhite()), ColorDepth::Ansi16));
    }

    public function testNamedColorsKeepAnsi16CodesAtRicherDepths(): void
    {
        $style = (new Style())->fg(Color::red());

        self::assertSame("\033[31m", AnsiRenderer::start($style, ColorDepth::Ansi256));
        self::assertSame("\033[31m", AnsiRenderer::start($style, ColorDepth::TrueColor));
    }

    public function testIndexedColorAtRicherDepths(): void
    {
        $foreground = (new Style())->fg(Color::indexed(196));
        $background = (new Style())->bg(Color::indexed(21));

        self::assertSame("\033[38;5;196m", AnsiRenderer::start($foreground, ColorDepth::Ansi256));
        self::assertSame("\033[38;5;196m", AnsiRenderer::start($foreground, ColorDepth::TrueColor));
        self::assertSame("\033[48;5;21m", AnsiRenderer::start($background, ColorDepth::Ansi256));
    }

    public function testIndexedColorDowngradesAtAnsi16(): void
    {
        self::assertSame(
            "\033[91m",
            AnsiRenderer::start((new Style())->fg(Color::indexed(196)), ColorDepth::Ansi16),
        );
        self::assertSame(
            "\033[101m",
            AnsiRenderer::start((new Style())->bg(Color::indexed(196)), ColorDepth::Ansi16),
        );
        self::assertSame(
            "\033[32m",
            AnsiRenderer::start((new Style())->fg(Color::indexed(2)), ColorDepth::Ansi16),
        );
    }

    public function testRgbColorAtTrueColor(): void
    {
        $foreground = (new Style())->fg(Color::rgb(1, 2, 3));
        $background = (new Style())->bg(Color::hex('#ff8800'));

        self::assertSame("\033[38;2;1;2;3m", AnsiRenderer::start($foreground, ColorDepth::TrueColor));
        self::assertSame("\033[48;2;255;136;0m", AnsiRenderer::start($background, ColorDepth::TrueColor));
    }

    public function testRgbColorDowngradesAtAnsi256(): void
    {
        self::assertSame(
            "\033[38;5;196m",
            AnsiRenderer::start((new Style())->fg(Color::rgb(255, 0, 0)), ColorDepth::Ansi256),
        );
        self::assertSame(
            "\033[38;5;244m",
            AnsiRenderer::start((new Style())->fg(Color::rgb(128, 128, 128)), ColorDepth::Ansi256),
        );
        self::assertSame(
            "\033[38;5;16m",
            AnsiRenderer::start((new Style())->fg(Color::rgb(0, 0, 0)), ColorDepth::Ansi256),
        );
    }

    public function testRgbColorDowngradesAtAnsi16(): void
    {
        self::assertSame(
            "\033[91m",
            AnsiRenderer::start((new Style())->fg(Color::rgb(255, 0, 0)), ColorDepth::Ansi16),
        );
        self::assertSame(
            "\033[30m",
            AnsiRenderer::start((new Style())->fg(Color::rgb(0, 0, 0)), ColorDepth::Ansi16),
        );
        self::assertSame(
            "\033[90m",
            AnsiRenderer::start((new Style())->fg(Color::rgb(128, 128, 128)), ColorDepth::Ansi16),
        );
    }

    public function testCombinesModifiersAndBothColors(): void
    {
        $style = (new Style())->bold()->fg(Color::red())->bg(Color::blue());

        self::assertSame("\033[1;31;44mtext\033[0m", AnsiRenderer::render('text', $style, ColorDepth::Ansi16));
    }
}
