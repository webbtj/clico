<?php

declare(strict_types=1);

namespace Webbtj\Clico\Tests\Support;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Webbtj\Clico\Support\Capabilities;
use Webbtj\Clico\Support\ColorDepth;

final class CapabilitiesTest extends TestCase
{
    public function testDefaultsForEmptyEnvironmentAndNonTty(): void
    {
        $caps = Capabilities::detect(env: [], isTty: false);

        self::assertFalse($caps->isInteractive());
        self::assertSame(ColorDepth::None, $caps->colorDepth());
        self::assertFalse($caps->supportsVt100());
        self::assertTrue($caps->supportsUnicode());
        self::assertSame(80, $caps->width());
        self::assertFalse($caps->isLegacyConsole());
    }

    public function testTtyWithXtermUsesAnsi16AndVt100AndUnicode(): void
    {
        $caps = Capabilities::detect(env: ['TERM' => 'xterm'], isTty: true, vt100: true);

        self::assertTrue($caps->isInteractive());
        self::assertSame(ColorDepth::Ansi16, $caps->colorDepth());
        self::assertTrue($caps->supportsVt100());
        self::assertTrue($caps->supportsUnicode());
        self::assertFalse($caps->isLegacyConsole());
    }

    public function testTtyTerm256ColorUsesAnsi256(): void
    {
        $caps = Capabilities::detect(env: ['TERM' => 'xterm-256color'], isTty: true, vt100: true);

        self::assertSame(ColorDepth::Ansi256, $caps->colorDepth());
        self::assertTrue($caps->supportsVt100());
    }

    public function testColorTermTrueColorOverridesTerm(): void
    {
        $caps = Capabilities::detect(
            env: ['TERM' => 'xterm-256color', 'COLORTERM' => 'truecolor'],
            isTty: true,
            vt100: true,
        );

        self::assertSame(ColorDepth::TrueColor, $caps->colorDepth());
    }

    public function testTermTrueColorEnablesTrueColor(): void
    {
        $caps = Capabilities::detect(env: ['TERM' => 'xterm-truecolor'], isTty: true, vt100: true);

        self::assertSame(ColorDepth::TrueColor, $caps->colorDepth());
    }

    public function testDumbTerminalDisablesColorVt100AndUnicode(): void
    {
        $caps = Capabilities::detect(env: ['TERM' => 'dumb'], isTty: true, vt100: true);

        self::assertTrue($caps->isInteractive());
        self::assertSame(ColorDepth::None, $caps->colorDepth());
        self::assertFalse($caps->supportsVt100());
        self::assertFalse($caps->supportsUnicode());
        self::assertFalse($caps->isLegacyConsole());
    }

    public function testNonTtyTermDoesNotEnableColor(): void
    {
        $caps = Capabilities::detect(env: ['TERM' => 'xterm-256color'], isTty: false);

        self::assertFalse($caps->isInteractive());
        self::assertSame(ColorDepth::None, $caps->colorDepth());
        self::assertFalse($caps->supportsVt100());
    }

    public function testNoColorBeatsForceColorAndKeepsVt100(): void
    {
        $caps = Capabilities::detect(
            env: ['NO_COLOR' => '1', 'FORCE_COLOR' => '3', 'TERM' => 'xterm-256color'],
            isTty: true,
            vt100: true,
        );

        self::assertSame(ColorDepth::None, $caps->colorDepth());
        self::assertTrue($caps->supportsVt100());
        self::assertTrue($caps->supportsUnicode());
        self::assertFalse($caps->isLegacyConsole());
    }

    public function testEmptyNoColorIsIgnored(): void
    {
        $caps = Capabilities::detect(
            env: ['NO_COLOR' => '', 'FORCE_COLOR' => '2', 'TERM' => 'xterm-256color'],
            isTty: false,
        );

        self::assertSame(ColorDepth::Ansi256, $caps->colorDepth());
    }

    public function testForceColorMapping(): void
    {
        $cases = [
            ['0', ColorDepth::None],
            ['1', ColorDepth::Ansi16],
            ['2', ColorDepth::Ansi256],
            ['3', ColorDepth::TrueColor],
        ];

        foreach ($cases as [$value, $expected]) {
            $caps = Capabilities::detect(env: ['FORCE_COLOR' => $value], isTty: false);
            self::assertSame($expected, $caps->colorDepth(), 'FORCE_COLOR=' . $value);
        }
    }

    public function testInvalidForceColorFallsThrough(): void
    {
        $tty = Capabilities::detect(
            env: ['FORCE_COLOR' => '4', 'TERM' => 'xterm-256color'],
            isTty: true,
            vt100: true,
        );
        $nonTty = Capabilities::detect(
            env: ['FORCE_COLOR' => '4', 'TERM' => 'xterm-256color'],
            isTty: false,
        );

        self::assertSame(ColorDepth::Ansi256, $tty->colorDepth());
        self::assertSame(ColorDepth::None, $nonTty->colorDepth());
    }

    public function testForceColorOverridesDumbForColorOnly(): void
    {
        $caps = Capabilities::detect(
            env: ['TERM' => 'dumb', 'FORCE_COLOR' => '3'],
            isTty: true,
            vt100: true,
        );

        self::assertSame(ColorDepth::TrueColor, $caps->colorDepth());
        self::assertFalse($caps->supportsVt100());
        self::assertFalse($caps->supportsUnicode());
    }

    public function testLegacyConsoleOverrideDisablesVt100ColorAndUnicode(): void
    {
        $caps = Capabilities::detect(
            env: ['TERM' => 'xterm-256color', 'CLICO_FORCE_LEGACY_CONSOLE' => '1'],
            isTty: true,
            vt100: true,
        );

        self::assertTrue($caps->isLegacyConsole());
        self::assertFalse($caps->supportsVt100());
        self::assertSame(ColorDepth::None, $caps->colorDepth());
        self::assertFalse($caps->supportsUnicode());
    }

    public function testForceColorStillOverridesLegacyConsoleColor(): void
    {
        $caps = Capabilities::detect(
            env: [
                'TERM' => 'xterm-256color',
                'CLICO_FORCE_LEGACY_CONSOLE' => '1',
                'FORCE_COLOR' => '2',
            ],
            isTty: true,
            vt100: true,
        );

        self::assertTrue($caps->isLegacyConsole());
        self::assertFalse($caps->supportsVt100());
        self::assertSame(ColorDepth::Ansi256, $caps->colorDepth());
        self::assertFalse($caps->supportsUnicode());
    }

    public function testAsciiOnlyOverrideDisablesUnicode(): void
    {
        $caps = Capabilities::detect(
            env: ['TERM' => 'xterm-256color', 'CLICO_ASCII_ONLY' => '1'],
            isTty: true,
            vt100: true,
        );

        self::assertFalse($caps->supportsUnicode());
        self::assertSame(ColorDepth::Ansi256, $caps->colorDepth());
        self::assertTrue($caps->supportsVt100());
        self::assertFalse($caps->isLegacyConsole());
    }

    public function testHostWithoutVt100BecomesLegacyConsole(): void
    {
        $caps = Capabilities::detect(
            env: ['TERM' => 'xterm-256color'],
            isTty: true,
            vt100: false,
        );

        self::assertTrue($caps->isLegacyConsole());
        self::assertFalse($caps->supportsVt100());
        self::assertSame(ColorDepth::None, $caps->colorDepth());
        self::assertFalse($caps->supportsUnicode());
    }

    public function testWidthPrecedence(): void
    {
        self::assertSame(132, Capabilities::detect(env: ['COLUMNS' => '132'], isTty: false)->width());
        self::assertSame(
            100,
            Capabilities::detect(env: ['COLUMNS' => '132'], isTty: false, width: 100)->width(),
        );
        self::assertSame(80, Capabilities::detect(env: ['COLUMNS' => '0'], isTty: false)->width());
        self::assertSame(80, Capabilities::detect(env: ['COLUMNS' => 'wide'], isTty: false)->width());
    }

    public function testInvalidWidthThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Capabilities::detect(env: [], isTty: false, width: 0);
    }

    public function testConstructorRejectsLegacyConsoleWithVt100(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Capabilities(true, ColorDepth::None, true, false, 80, true);
    }

    public function testDetectRejectsNonResourceStream(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Capabilities::detect(stream: 'stdout', env: [], isTty: false);
    }

    public function testStreamResourceIsDetectedAsNonTty(): void
    {
        $stream = fopen('php://memory', 'r+');
        if (!is_resource($stream)) {
            throw new RuntimeException('Could not open memory stream.');
        }

        try {
            $caps = Capabilities::detect(stream: $stream, env: []);
        } finally {
            fclose($stream);
        }

        self::assertFalse($caps->isInteractive());
        self::assertSame(ColorDepth::None, $caps->colorDepth());
        self::assertFalse($caps->supportsVt100());
    }

    public function testConstructorExposesValues(): void
    {
        $caps = new Capabilities(true, ColorDepth::Ansi256, true, true, 120, false);

        self::assertTrue($caps->isInteractive());
        self::assertSame(ColorDepth::Ansi256, $caps->colorDepth());
        self::assertTrue($caps->supportsVt100());
        self::assertTrue($caps->supportsUnicode());
        self::assertSame(120, $caps->width());
        self::assertFalse($caps->isLegacyConsole());
    }
}
