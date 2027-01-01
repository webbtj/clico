<?php

declare(strict_types=1);

namespace Webbtj\Clico\Tests\Support;

use PHPUnit\Framework\TestCase;
use Webbtj\Clico\Support\Verbosity;

final class VerbosityTest extends TestCase
{
    public function testCasesUseLockedNumericTiers(): void
    {
        $cases = Verbosity::cases();

        self::assertSame(
            ['Silent', 'Quiet', 'Normal', 'Verbose', 'VeryVerbose', 'Debug'],
            array_map(static fn (Verbosity $verbosity): string => $verbosity->name, $cases),
        );
        self::assertSame(
            [-2, -1, 0, 1, 2, 3],
            array_map(static fn (Verbosity $verbosity): int => $verbosity->value, $cases),
        );
    }

    public function testBackedLookupReturnsCases(): void
    {
        self::assertSame(Verbosity::Silent, Verbosity::from(-2));
        self::assertSame(Verbosity::Normal, Verbosity::from(0));
        self::assertSame(Verbosity::Debug, Verbosity::from(3));
    }
}
