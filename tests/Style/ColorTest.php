<?php

declare(strict_types=1);

namespace Webbtj\Clico\Tests\Style;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Webbtj\Clico\Style\Color;

final class ColorTest extends TestCase
{
    public function testNamedColorsExposePaletteIndexAndRgb(): void
    {
        $red = Color::red();
        self::assertTrue($red->isNamed());
        self::assertSame(1, $red->paletteIndex());
        self::assertSame([128, 0, 0], $red->toRgb());

        $brightWhite = Color::brightWhite();
        self::assertTrue($brightWhite->isNamed());
        self::assertSame(15, $brightWhite->paletteIndex());
        self::assertSame([255, 255, 255], $brightWhite->toRgb());
    }

    public function testAllNamedColorsHaveDistinctIndices(): void
    {
        $colors = [
            Color::black(), Color::red(), Color::green(), Color::yellow(),
            Color::blue(), Color::magenta(), Color::cyan(), Color::white(),
            Color::brightBlack(), Color::brightRed(), Color::brightGreen(), Color::brightYellow(),
            Color::brightBlue(), Color::brightMagenta(), Color::brightCyan(), Color::brightWhite(),
        ];

        $indices = array_map(static fn (Color $color): int => $color->paletteIndex() ?? -1, $colors);

        self::assertSame(range(0, 15), $indices);
    }

    public function testIndexedColorsResolvePaletteRgb(): void
    {
        $black = Color::indexed(0);
        self::assertFalse($black->isNamed());
        self::assertSame(0, $black->paletteIndex());
        self::assertSame([0, 0, 0], $black->toRgb());

        self::assertSame([255, 0, 0], Color::indexed(196)->toRgb());
        self::assertSame([255, 255, 255], Color::indexed(231)->toRgb());
        self::assertSame([8, 8, 8], Color::indexed(232)->toRgb());
        self::assertSame([238, 238, 238], Color::indexed(255)->toRgb());
    }

    public function testRgbColorsStoreChannels(): void
    {
        $color = Color::rgb(1, 2, 3);

        self::assertFalse($color->isNamed());
        self::assertNull($color->paletteIndex());
        self::assertSame([1, 2, 3], $color->toRgb());
    }

    public function testHexParsesWithAndWithoutHash(): void
    {
        self::assertSame([255, 136, 0], Color::hex('#ff8800')->toRgb());
        self::assertSame([255, 136, 0], Color::hex('FF8800')->toRgb());
        self::assertNull(Color::hex('#ff8800')->paletteIndex());
    }

    public function testIndexedRejectsOutOfRangeIndex(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Color::indexed(256);
    }

    public function testIndexedRejectsNegativeIndex(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Color::indexed(-1);
    }

    public function testRgbRejectsOutOfRangeChannel(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Color::rgb(0, 256, 0);
    }

    public function testHexRejectsMalformedValue(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Color::hex('#fff');
    }

    public function testHexRejectsNonHexCharacters(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Color::hex('zzzzzz');
    }
}
