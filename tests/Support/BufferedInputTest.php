<?php

declare(strict_types=1);

namespace Webbtj\Clico\Tests\Support;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Webbtj\Clico\Support\BufferedInput;

final class BufferedInputTest extends TestCase
{
    public function testDefaults(): void
    {
        $input = new BufferedInput();

        self::assertTrue($input->isInteractive());
        self::assertNull($input->readLine());
    }

    public function testReturnsScriptedLinesWithCrLfNormalizationAndEof(): void
    {
        $input = new BufferedInput(["alpha\r\n", "beta\n", "gamma\r", ''], false);

        self::assertFalse($input->isInteractive());
        self::assertSame('alpha', $input->readLine());
        self::assertSame('beta', $input->readLine());
        self::assertSame('gamma', $input->readLine());
        self::assertSame('', $input->readLine());
        self::assertNull($input->readLine());
        self::assertNull($input->readLine());
    }

    public function testRejectsNonStringLines(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new BufferedInput(['ok', 42]);
    }
}
