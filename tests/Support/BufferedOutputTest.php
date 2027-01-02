<?php

declare(strict_types=1);

namespace Webbtj\Clico\Tests\Support;

use PHPUnit\Framework\TestCase;
use Webbtj\Clico\Support\BufferedOutput;
use Webbtj\Clico\Support\Capabilities;
use Webbtj\Clico\Support\ColorDepth;
use Webbtj\Clico\Support\Verbosity;

final class BufferedOutputTest extends TestCase
{
    public function testDefaults(): void
    {
        $output = new BufferedOutput();

        self::assertSame('', $output->contents());
        self::assertFalse($output->isInteractive());
        self::assertSame(80, $output->width());
        self::assertNull($output->stream());
        self::assertSame(Verbosity::Normal, $output->verbosity());
    }

    public function testWritesAndClearsContents(): void
    {
        $output = new BufferedOutput();

        $output->write('a');
        $output->writeln('b');
        $output->writeln();
        $output->write('c');

        self::assertSame("ab\n\nc", $output->contents());

        $output->clear();

        self::assertSame('', $output->contents());
    }

    public function testExposesInjectedCapabilitiesAndVerbosity(): void
    {
        $capabilities = new Capabilities(true, ColorDepth::Ansi256, true, true, 120);
        $output = new BufferedOutput($capabilities, Verbosity::Verbose);

        self::assertTrue($output->isInteractive());
        self::assertSame(120, $output->width());
        self::assertSame(Verbosity::Verbose, $output->verbosity());
    }
}
