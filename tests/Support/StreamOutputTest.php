<?php

declare(strict_types=1);

namespace Webbtj\Clico\Tests\Support;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Webbtj\Clico\Support\Capabilities;
use Webbtj\Clico\Support\ColorDepth;
use Webbtj\Clico\Support\OutputTarget;
use Webbtj\Clico\Support\StreamOutput;
use Webbtj\Clico\Support\Verbosity;

final class StreamOutputTest extends TestCase
{
    public function testWritesTextAndLinesToStream(): void
    {
        $stream = self::memoryStream();
        $output = new StreamOutput($stream, capabilities: self::capabilities());

        $output->write('hello');
        $output->writeln(' world');
        $output->writeln();
        $output->write('');

        self::assertSame("hello world\n\n", self::contents($stream));
        self::assertSame($stream, $output->stream());
    }

    public function testExposesInjectedCapabilitiesAndVerbosity(): void
    {
        $capabilities = new Capabilities(true, ColorDepth::Ansi16, true, true, 100);
        $output = new StreamOutput(
            self::memoryStream(),
            capabilities: $capabilities,
            verbosity: Verbosity::Debug,
        );

        self::assertTrue($output->isInteractive());
        self::assertSame(100, $output->width());
        self::assertSame(Verbosity::Debug, $output->verbosity());
    }

    public function testDefaultsToDetectedCapabilitiesForMemoryStream(): void
    {
        $output = new StreamOutput(self::memoryStream());

        self::assertFalse($output->isInteractive());
        self::assertSame(Verbosity::Normal, $output->verbosity());
        self::assertGreaterThanOrEqual(1, $output->width());
    }

    public function testRejectsNonResourceStream(): void
    {
        /** @var mixed $invalid */
        $invalid = 'not-a-stream';

        $this->expectException(InvalidArgumentException::class);
        new StreamOutput($invalid);
    }

    public function testExplicitStreamOverridesTarget(): void
    {
        $stream = self::memoryStream();
        $output = new StreamOutput($stream, target: OutputTarget::Stderr, capabilities: self::capabilities());

        self::assertSame($stream, $output->stream());
    }

    public function testTargetResolvesStandardStreams(): void
    {
        if (!defined('STDOUT') || !defined('STDERR')) {
            self::markTestSkipped('Standard streams are not defined in this SAPI.');
        }

        $stdout = constant('STDOUT');
        $stderr = constant('STDERR');
        if (!is_resource($stdout) || !is_resource($stderr)) {
            self::markTestSkipped('Standard streams are not resources in this SAPI.');
        }

        $stdoutOutput = new StreamOutput(target: OutputTarget::Stdout);
        $stderrOutput = new StreamOutput(target: OutputTarget::Stderr);
        $autoOutput = new StreamOutput(target: OutputTarget::Auto);

        self::assertSame($stdout, $stdoutOutput->stream());
        self::assertSame($stderr, $stderrOutput->stream());
        self::assertSame(stream_isatty($stdout) ? $stdout : $stderr, $autoOutput->stream());
    }

    public function testThrowsWhenWritingToReadOnlyStream(): void
    {
        $stream = fopen('php://memory', 'r');
        if (!is_resource($stream)) {
            throw new RuntimeException('Could not open memory stream.');
        }
        $output = new StreamOutput($stream, capabilities: self::capabilities());

        $this->expectException(RuntimeException::class);
        $output->write('blocked');
    }

    /**
     * @return resource
     */
    private static function memoryStream(): mixed
    {
        $stream = fopen('php://memory', 'r+');
        if (!is_resource($stream)) {
            throw new RuntimeException('Could not open memory stream.');
        }

        return $stream;
    }

    /**
     * @param resource $stream
     */
    private static function contents(mixed $stream): string
    {
        rewind($stream);
        $contents = stream_get_contents($stream);

        return $contents === false ? '' : $contents;
    }

    private static function capabilities(bool $interactive = false, int $width = 80): Capabilities
    {
        return new Capabilities($interactive, ColorDepth::None, false, true, $width);
    }
}
