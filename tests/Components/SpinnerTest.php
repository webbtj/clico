<?php

declare(strict_types=1);

namespace Webbtj\Clico\Tests\Components;

use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Webbtj\Clico\Components\Spinner;
use Webbtj\Clico\Support\BufferedOutput;
use Webbtj\Clico\Support\Capabilities;
use Webbtj\Clico\Support\ColorDepth;

final class SpinnerTest extends TestCase
{
    public function testDefaultsToBrailleAnd80MsWhenUnicodeSupported(): void
    {
        $capabilities = self::capabilities(vt100: true);
        $output = new BufferedOutput($capabilities);
        $spinner = new Spinner($output, $capabilities);

        self::assertSame(Spinner::BRAILLE_FRAMES, $spinner->frames());
        self::assertSame(80, $spinner->intervalMs());
        self::assertSame('⠋', $spinner->frame());
    }

    public function testDefaultsToAsciiAnd120MsWhenUnicodeUnsupported(): void
    {
        $capabilities = self::capabilities(vt100: true, unicode: false);
        $output = new BufferedOutput($capabilities);
        $spinner = new Spinner($output, $capabilities);

        self::assertSame(Spinner::ASCII_FRAMES, $spinner->frames());
        self::assertSame(120, $spinner->intervalMs());
        self::assertSame('|', $spinner->frame());
    }

    public function testTickAdvancesFramesAndFinishRestoresCursor(): void
    {
        $capabilities = self::capabilities(vt100: true);
        $output = new BufferedOutput($capabilities);
        $spinner = new Spinner(
            $output,
            $capabilities,
            message: 'Work',
            frames: ['a', 'b', 'c'],
        );

        self::assertSame('a', $spinner->tick());
        self::assertSame('b', $spinner->tick());
        self::assertSame('c', $spinner->tick());
        self::assertSame('a', $spinner->tick());
        $spinner->finish('Done');
        $spinner->finish('Ignored');

        self::assertSame(
            "\033[?25l"
            . "\r\033[2Ka Work"
            . "\r\033[2Kb Work"
            . "\r\033[2Kc Work"
            . "\r\033[2Ka Work"
            . "\r\033[2KDone\n"
            . "\033[?25h",
            $output->contents(),
        );
    }

    public function testLegacyConsoleRedrawsWithoutVt100Codes(): void
    {
        $capabilities = self::capabilities(vt100: false, legacy: true);
        $output = new BufferedOutput($capabilities);
        $spinner = new Spinner($output, $capabilities, message: 'Work', frames: ['a', 'b']);

        self::assertSame('a', $spinner->tick());
        self::assertSame('b', $spinner->tick());
        $spinner->finish('x');

        self::assertSame("\ra Work\rb Work\rx     \n", $output->contents());
    }

    public function testNonTtyFallbackPrintsStartAndFinalLines(): void
    {
        $capabilities = self::capabilities(vt100: false, interactive: false);
        $output = new BufferedOutput($capabilities);
        $spinner = new Spinner($output, $capabilities, message: 'Work', frames: ['-', '\\']);

        self::assertSame('-', $spinner->tick());
        self::assertSame('\\', $spinner->tick());
        $spinner->finish('Done');

        self::assertSame("- Work\nDone\n", $output->contents());
    }

    public function testClampsPositiveSpeedsBelow20Ms(): void
    {
        $capabilities = self::capabilities(vt100: true);
        $output = new BufferedOutput($capabilities);
        $spinner = new Spinner($output, $capabilities, frames: ['a', 'b'], intervalMs: 5);

        self::assertSame(20, $spinner->intervalMs());
    }

    public function testNarrowTerminalTruncatesFramesAndFinalMessage(): void
    {
        $capabilities = self::capabilities(vt100: true, width: 6);
        $output = new BufferedOutput($capabilities);
        $spinner = new Spinner(
            $output,
            $capabilities,
            message: 'Working hard',
            frames: ['a', 'b'],
        );

        self::assertSame('a', $spinner->tick());
        self::assertSame('b', $spinner->tick());
        $spinner->finish('abcdef');

        self::assertSame(
            "\033[?25l\r\033[2Ka Wor\r\033[2Kb Wor\r\033[2Kabcde\n\033[?25h",
            $output->contents(),
        );
    }

    public function testClampsAt20MsAndKeepsHigherSpeeds(): void
    {
        $capabilities = self::capabilities(vt100: true);
        $output = new BufferedOutput($capabilities);

        self::assertSame(20, (new Spinner($output, $capabilities, frames: ['a'], intervalMs: 20))->intervalMs());
        self::assertSame(21, (new Spinner($output, $capabilities, frames: ['a'], intervalMs: 21))->intervalMs());
    }

    public function testSpinRunsWorkAndFinishesSpinner(): void
    {
        $capabilities = self::capabilities(vt100: true);
        $output = new BufferedOutput($capabilities);
        $spinner = new Spinner($output, $capabilities, message: 'Work', frames: ['-']);

        $result = $spinner->spin(static fn (): string => 'ok', 'Done');

        self::assertSame('ok', $result);
        self::assertSame(
            "\033[?25l\r\033[2K- Work\r\033[2KDone\n\033[?25h",
            $output->contents(),
        );
    }

    public function testSpinRestoresCursorAndFinishesOnException(): void
    {
        $capabilities = self::capabilities(vt100: true);
        $output = new BufferedOutput($capabilities);
        $spinner = new Spinner($output, $capabilities, message: 'Work', frames: ['-']);

        try {
            $spinner->spin(static function (): never {
                throw new RuntimeException('boom');
            });
        } catch (RuntimeException $exception) {
            self::assertSame('boom', $exception->getMessage());
        }

        self::assertSame(
            "\033[?25l\r\033[2K- Work\r\033[2K- Work\n\033[?25h",
            $output->contents(),
        );
    }

    public function testTickAfterFinishThrowsLogicException(): void
    {
        $capabilities = self::capabilities(vt100: true);
        $output = new BufferedOutput($capabilities);
        $spinner = new Spinner($output, $capabilities, frames: ['-']);
        $spinner->finish();

        $this->expectException(LogicException::class);
        $spinner->tick();
    }

    public function testRejectsEmptyFrameArray(): void
    {
        $capabilities = self::capabilities(vt100: true);
        $output = new BufferedOutput($capabilities);

        $this->expectException(InvalidArgumentException::class);
        new Spinner($output, $capabilities, frames: []);
    }

    public function testRejectsEmptyFrameElement(): void
    {
        $capabilities = self::capabilities(vt100: true);
        $output = new BufferedOutput($capabilities);

        $this->expectException(InvalidArgumentException::class);
        new Spinner($output, $capabilities, frames: ['a', '']);
    }

    public function testRejectsNonStringFrame(): void
    {
        $capabilities = self::capabilities(vt100: true);
        $output = new BufferedOutput($capabilities);

        $this->expectException(InvalidArgumentException::class);
        new Spinner($output, $capabilities, frames: ['a', 1]);
    }

    public function testRejectsMismatchedFrameWidths(): void
    {
        $capabilities = self::capabilities(vt100: true);
        $output = new BufferedOutput($capabilities);

        $this->expectException(InvalidArgumentException::class);
        new Spinner($output, $capabilities, frames: ['a', 'bb']);
    }

    public function testRejectsMultiLineFrame(): void
    {
        $capabilities = self::capabilities(vt100: true);
        $output = new BufferedOutput($capabilities);

        $this->expectException(InvalidArgumentException::class);
        new Spinner($output, $capabilities, frames: ["a\nb"]);
    }

    public function testRejectsMultiLineMessage(): void
    {
        $capabilities = self::capabilities(vt100: true);
        $output = new BufferedOutput($capabilities);

        $this->expectException(InvalidArgumentException::class);
        new Spinner($output, $capabilities, message: "one\ntwo");
    }

    public function testRejectsZeroSpeed(): void
    {
        $capabilities = self::capabilities(vt100: true);
        $output = new BufferedOutput($capabilities);

        $this->expectException(InvalidArgumentException::class);
        new Spinner($output, $capabilities, frames: ['a'], intervalMs: 0);
    }

    public function testRejectsNegativeSpeed(): void
    {
        $capabilities = self::capabilities(vt100: true);
        $output = new BufferedOutput($capabilities);

        $this->expectException(InvalidArgumentException::class);
        new Spinner($output, $capabilities, frames: ['a'], intervalMs: -10);
    }

    private static function capabilities(
        bool $vt100,
        bool $interactive = true,
        bool $legacy = false,
        bool $unicode = true,
        int $width = 80,
    ): Capabilities {
        return new Capabilities($interactive, ColorDepth::None, $vt100, $unicode, $width, $legacy);
    }
}
