<?php

declare(strict_types=1);

namespace Webbtj\Clico\Tests\Support;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Webbtj\Clico\Support\Capabilities;
use Webbtj\Clico\Support\ColorDepth;
use Webbtj\Clico\Support\StreamInput;

final class StreamInputTest extends TestCase
{
    public function testReadsLinesWithCrLfAndCrNormalization(): void
    {
        $input = new StreamInput(self::streamWith("alpha\nbeta\r\ngamma\r\n\nsolo\r"), self::capabilities(false));

        self::assertSame('alpha', $input->readLine());
        self::assertSame('beta', $input->readLine());
        self::assertSame('gamma', $input->readLine());
        self::assertSame('', $input->readLine());
        self::assertSame('solo', $input->readLine());
        self::assertNull($input->readLine());
        self::assertNull($input->readLine());
    }

    public function testEmptyStreamReturnsNullImmediately(): void
    {
        $input = new StreamInput(self::streamWith(''), self::capabilities(false));

        self::assertNull($input->readLine());
    }

    public function testIsInteractiveUsesInjectedCapabilities(): void
    {
        self::assertTrue((new StreamInput(self::streamWith(''), self::capabilities(true)))->isInteractive());
        self::assertFalse((new StreamInput(self::streamWith(''), self::capabilities(false)))->isInteractive());
    }

    public function testDefaultsToDetectedCapabilitiesForMemoryStream(): void
    {
        $input = new StreamInput(self::streamWith(''));

        self::assertFalse($input->isInteractive());
    }

    public function testRejectsNonResourceStream(): void
    {
        /** @var mixed $invalid */
        $invalid = 'stdin';

        $this->expectException(InvalidArgumentException::class);
        new StreamInput($invalid);
    }

    public function testReadLineWithTimeoutReadsAvailableLine(): void
    {
        $pair = self::socketPair();
        if ($pair === null) {
            self::markTestSkipped('stream_socket_pair is not available.');
        }
        [$read, $write] = $pair;
        try {
            self::assertIsInt(fwrite($write, "beta\n"));
            $input = new StreamInput($read, self::capabilities(false));

            self::assertSame('beta', $input->readLine(1.0));
        } finally {
            fclose($read);
            fclose($write);
        }
    }

    public function testReadLineWithTimeoutReturnsNullWhenNoInputArrives(): void
    {
        $pair = self::socketPair();
        if ($pair === null) {
            self::markTestSkipped('stream_socket_pair is not available.');
        }
        [$read, $write] = $pair;
        try {
            $input = new StreamInput($read, self::capabilities(false));
            $start = hrtime(true);

            self::assertNull($input->readLine(0.02));

            $elapsed = (hrtime(true) - $start) / 1_000_000_000;
            self::assertLessThan(1.0, $elapsed);
        } finally {
            fclose($read);
            fclose($write);
        }
    }

    public function testReadLineRejectsNonPositiveTimeout(): void
    {
        $input = new StreamInput(self::streamWith(''), self::capabilities(false));

        $this->expectException(InvalidArgumentException::class);
        $input->readLine(0.0);
    }

    /**
     * @return array{0: resource, 1: resource}|null
     */
    private static function socketPair(): ?array
    {
        if (!function_exists('stream_socket_pair')) {
            return null;
        }

        $pair = @stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        if (!is_array($pair) || !isset($pair[0], $pair[1])) {
            return null;
        }
        if (!is_resource($pair[0]) || !is_resource($pair[1])) {
            return null;
        }

        return [$pair[0], $pair[1]];
    }

    /**
     * @return resource
     */
    private static function streamWith(string $contents): mixed
    {
        $stream = fopen('php://memory', 'r+');
        if (!is_resource($stream)) {
            throw new RuntimeException('Could not open memory stream.');
        }
        fwrite($stream, $contents);
        rewind($stream);

        return $stream;
    }

    private static function capabilities(bool $interactive): Capabilities
    {
        return new Capabilities($interactive, ColorDepth::None, false, true, 80);
    }
}
