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
