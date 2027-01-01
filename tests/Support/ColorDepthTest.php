<?php

declare(strict_types=1);

namespace Webbtj\Clico\Tests\Support;

use PHPUnit\Framework\TestCase;
use Webbtj\Clico\Support\ColorDepth;

final class ColorDepthTest extends TestCase
{
    public function testCasesUseOrderedTierValues(): void
    {
        $cases = ColorDepth::cases();

        self::assertSame(
            ['None', 'Ansi16', 'Ansi256', 'TrueColor'],
            array_map(static fn (ColorDepth $depth): string => $depth->name, $cases),
        );
        self::assertSame(
            [0, 1, 2, 3],
            array_map(static fn (ColorDepth $depth): int => $depth->value, $cases),
        );
    }

    public function testBackedLookupReturnsCases(): void
    {
        self::assertSame(ColorDepth::None, ColorDepth::from(0));
        self::assertSame(ColorDepth::Ansi16, ColorDepth::from(1));
        self::assertSame(ColorDepth::Ansi256, ColorDepth::from(2));
        self::assertSame(ColorDepth::TrueColor, ColorDepth::from(3));
    }
}
