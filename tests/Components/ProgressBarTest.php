<?php

declare(strict_types=1);

namespace Webbtj\Clico\Tests\Components;

use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\TestCase;
use Webbtj\Clico\Components\ProgressBar;
use Webbtj\Clico\Support\BufferedOutput;
use Webbtj\Clico\Support\Capabilities;
use Webbtj\Clico\Support\ColorDepth;

final class ProgressBarTest extends TestCase
{
    public function testAdvancesAndFinishesOnVt100(): void
    {
        $capabilities = self::capabilities(vt100: true);
        $output = new BufferedOutput($capabilities);
        $bar = new ProgressBar(
            $output,
            total: 2,
            capabilities: $capabilities,
            barWidth: 4,
            minIntervalMs: 0,
        );

        $bar->advance();
        $bar->finish();

        self::assertSame(
            "\r\033[2K[░░░░] 0% (0/2)"
            . "\r\033[2K[██░░] 50% (1/2)"
            . "\r\033[2K[████] 100% (2/2)\n",
            $output->contents(),
        );
    }

    public function testIncludesLabelAndSetCurrentApplies(): void
    {
        $capabilities = self::capabilities(vt100: true);
        $output = new BufferedOutput($capabilities);
        $bar = new ProgressBar(
            $output,
            total: 4,
            capabilities: $capabilities,
            label: 'Work',
            barWidth: 4,
            minIntervalMs: 0,
        );

        $bar->setCurrent(2);
        $bar->advance(10);
        $bar->finish();

        self::assertSame(
            "\r\033[2KWork [░░░░] 0% (0/4)"
            . "\r\033[2KWork [██░░] 50% (2/4)"
            . "\r\033[2KWork [████] 100% (4/4)"
            . "\r\033[2KWork [████] 100% (4/4)\n",
            $output->contents(),
        );
    }

    public function testUsesAsciiBarWhenUnicodeIsUnsupported(): void
    {
        $capabilities = self::capabilities(vt100: true, unicode: false);
        $output = new BufferedOutput($capabilities);
        $bar = new ProgressBar(
            $output,
            total: 2,
            capabilities: $capabilities,
            barWidth: 4,
            minIntervalMs: 0,
        );

        $bar->finish();

        self::assertSame(
            "\r\033[2K[----] 0% (0/2)"
            . "\r\033[2K[####] 100% (2/2)\n",
            $output->contents(),
        );
    }

    public function testNonTtyPrintsMilestoneLinesAndFinalLine(): void
    {
        $capabilities = self::capabilities(vt100: false, interactive: false);
        $output = new BufferedOutput($capabilities);
        $bar = new ProgressBar(
            $output,
            total: 10,
            capabilities: $capabilities,
            barWidth: 10,
            milestoneStep: 25,
            minIntervalMs: 0,
        );

        $bar->advance(2);
        $bar->advance(3);
        $bar->advance(4);
        $bar->advance(1);
        $bar->finish();

        self::assertSame(
            "[░░░░░░░░░░] 0% (0/10)\n"
            . "[█████░░░░░] 50% (5/10)\n"
            . "[█████████░] 90% (9/10)\n"
            . "[██████████] 100% (10/10)\n",
            $output->contents(),
        );
    }

    public function testLegacyConsoleRedrawsWithoutMilestoneLines(): void
    {
        $capabilities = self::capabilities(vt100: false, legacy: true);
        $output = new BufferedOutput($capabilities);
        $bar = new ProgressBar(
            $output,
            total: 2,
            capabilities: $capabilities,
            barWidth: 4,
            minIntervalMs: 0,
        );

        $bar->advance();
        $bar->finish();

        self::assertSame(
            "\r[░░░░] 0% (0/2)"
            . "\r[██░░] 50% (1/2)"
            . "\r[████] 100% (2/2)\n",
            $output->contents(),
        );
    }

    public function testNarrowTerminalTruncatesWholeFrameToWidthMinusOne(): void
    {
        $capabilities = self::capabilities(vt100: true, width: 6);
        $output = new BufferedOutput($capabilities);
        $bar = new ProgressBar(
            $output,
            total: 2,
            capabilities: $capabilities,
            barWidth: 20,
            minIntervalMs: 0,
        );

        $bar->finish();

        self::assertSame(
            "\r\033[2K[░░░░\r\033[2K[████\n",
            $output->contents(),
        );
    }

    public function testFinishIsIdempotent(): void
    {
        $capabilities = self::capabilities(vt100: true);
        $output = new BufferedOutput($capabilities);
        $bar = new ProgressBar(
            $output,
            total: 1,
            capabilities: $capabilities,
            barWidth: 2,
            minIntervalMs: 0,
        );

        $bar->finish();
        $bar->finish();

        self::assertSame(
            "\r\033[2K[░░] 0% (0/1)\r\033[2K[██] 100% (1/1)\n",
            $output->contents(),
        );
    }

    public function testRejectsNonPositiveTotal(): void
    {
        $output = new BufferedOutput();

        $this->expectException(InvalidArgumentException::class);
        new ProgressBar($output, total: 0);
    }

    public function testRejectsNonPositiveBarWidth(): void
    {
        $output = new BufferedOutput();

        $this->expectException(InvalidArgumentException::class);
        new ProgressBar($output, total: 1, barWidth: 0);
    }

    public function testRejectsInvalidMilestoneStep(): void
    {
        $output = new BufferedOutput();

        $this->expectException(InvalidArgumentException::class);
        new ProgressBar($output, total: 1, milestoneStep: 101);
    }

    public function testRejectsNonPositiveAdvanceStep(): void
    {
        $output = new BufferedOutput();
        $bar = new ProgressBar($output, total: 1);

        $this->expectException(InvalidArgumentException::class);
        $bar->advance(0);
    }

    public function testRejectsOutOfRangeCurrentValue(): void
    {
        $output = new BufferedOutput();
        $bar = new ProgressBar($output, total: 2);

        $this->expectException(InvalidArgumentException::class);
        $bar->setCurrent(3);
    }

    public function testRejectsUpdateAfterFinish(): void
    {
        $output = new BufferedOutput();
        $bar = new ProgressBar($output, total: 1);
        $bar->finish();

        $this->expectException(LogicException::class);
        $bar->advance();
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
