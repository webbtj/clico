<?php

declare(strict_types=1);

namespace Webbtj\Clico\Tests\Components;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Webbtj\Clico\Components\LiveLine;
use Webbtj\Clico\Support\BufferedOutput;
use Webbtj\Clico\Support\Capabilities;
use Webbtj\Clico\Support\ColorDepth;

final class LiveLineTest extends TestCase
{
    public function testVt100StartUpdateFinish(): void
    {
        $output = new BufferedOutput();
        $line = new LiveLine($output, self::capabilities(vt100: true), minIntervalMs: 0);

        $line->start('one');
        $line->update('two');
        $line->finish('done');

        self::assertSame(
            "\r\033[2Kone\r\033[2Ktwo\r\033[2Kdone\n",
            $output->contents(),
        );
    }

    public function testLegacyStartUpdateFinishPadsToPreviousWidth(): void
    {
        $output = new BufferedOutput();
        $line = new LiveLine(
            $output,
            self::capabilities(vt100: false, legacy: true),
            minIntervalMs: 0,
        );

        $line->start('hello');
        $line->update('hi');
        $line->finish('x');

        self::assertSame(
            "\rhello\rhi   \rx \n",
            $output->contents(),
        );
    }

    public function testNonTtyFallbackPrintsStartAndFinalLines(): void
    {
        $output = new BufferedOutput();
        $line = new LiveLine(
            $output,
            self::capabilities(vt100: false, interactive: false),
            minIntervalMs: 0,
        );

        $line->start('working');
        $line->update('half');
        $line->finish('done');

        self::assertSame("working\ndone\n", $output->contents());
    }

    public function testDumbInteractiveFallbackPrintsStartAndFinalLines(): void
    {
        $output = new BufferedOutput();
        $line = new LiveLine($output, self::capabilities(vt100: false), minIntervalMs: 0);

        $line->start('working');
        $line->update('half');
        $line->finish('done');

        self::assertSame("working\ndone\n", $output->contents());
    }

    public function testTruncatesFrameToWidthMinusOne(): void
    {
        $capabilities = self::capabilities(vt100: true, width: 6);
        $output = new BufferedOutput($capabilities);
        $line = new LiveLine($output, $capabilities, minIntervalMs: 0);

        $line->start('123456789');
        $line->finish('abcdef');

        self::assertSame(
            "\r\033[2K12345\r\033[2Kabcde\n",
            $output->contents(),
        );
    }

    public function testWidthOneProducesEmptyFrames(): void
    {
        $capabilities = self::capabilities(vt100: true, width: 1);
        $output = new BufferedOutput($capabilities);
        $line = new LiveLine($output, $capabilities, minIntervalMs: 0);

        $line->start('long');
        $line->finish('x');

        self::assertSame("\r\033[2K\r\033[2K\n", $output->contents());
    }

    public function testTruncationPreservesAnsiStyles(): void
    {
        $capabilities = self::capabilities(vt100: true, width: 6);
        $output = new BufferedOutput($capabilities);
        $line = new LiveLine($output, $capabilities, minIntervalMs: 0);

        $line->start("\033[31m123456\033[0m");

        self::assertSame(
            "\r\033[2K\033[31m12345\033[0m",
            $output->contents(),
        );
    }

    public function testThrottlesUpdatesUsingClock(): void
    {
        $now = 0;
        $clock = static function () use (&$now): int {
            return $now;
        };
        $output = new BufferedOutput();
        $line = new LiveLine(
            $output,
            self::capabilities(vt100: true),
            minIntervalMs: 33,
            clock: $clock,
        );

        $line->start('frame0');
        $now = 10_000_000;
        $line->update('frame1');
        $now = 33_000_000;
        $line->update('frame2');
        $now = 40_000_000;
        $line->update('frame3');
        $now = 66_000_000;
        $line->update('frame4');
        $line->finish('frame5');

        self::assertSame(
            "\r\033[2Kframe0\r\033[2Kframe2\r\033[2Kframe4\r\033[2Kframe5\n",
            $output->contents(),
        );
    }

    public function testUpdateBeforeStartAutoStarts(): void
    {
        $output = new BufferedOutput();
        $line = new LiveLine($output, self::capabilities(vt100: true), minIntervalMs: 0);

        $line->update('first');
        $line->finish();

        self::assertSame("\r\033[2Kfirst\r\033[2Kfirst\n", $output->contents());
    }

    public function testFinishIsIdempotent(): void
    {
        $output = new BufferedOutput();
        $line = new LiveLine($output, self::capabilities(vt100: true), minIntervalMs: 0);

        $line->start('one');
        $line->finish('two');
        $line->update('three');
        $line->finish('four');

        self::assertSame("\r\033[2Kone\r\033[2Ktwo\n", $output->contents());
    }

    public function testRejectsNegativeMinInterval(): void
    {
        $output = new BufferedOutput();

        $this->expectException(InvalidArgumentException::class);
        new LiveLine($output, self::capabilities(vt100: true), minIntervalMs: -1);
    }

    public function testRejectsMultiLineFrame(): void
    {
        $output = new BufferedOutput();
        $line = new LiveLine($output, self::capabilities(vt100: true), minIntervalMs: 0);

        $this->expectException(InvalidArgumentException::class);
        $line->start("one\ntwo");
    }

    private static function capabilities(
        bool $vt100,
        bool $interactive = true,
        bool $legacy = false,
        int $width = 80,
    ): Capabilities {
        return new Capabilities($interactive, ColorDepth::None, $vt100, true, $width, $legacy);
    }
}
