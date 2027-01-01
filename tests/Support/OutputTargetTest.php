<?php

declare(strict_types=1);

namespace Webbtj\Clico\Tests\Support;

use PHPUnit\Framework\TestCase;
use Webbtj\Clico\Support\OutputTarget;

final class OutputTargetTest extends TestCase
{
    public function testCasesAreAutoStdoutAndStderr(): void
    {
        self::assertSame(
            ['Auto', 'Stdout', 'Stderr'],
            array_map(static fn (OutputTarget $target): string => $target->name, OutputTarget::cases()),
        );
    }

    public function testCasesAreDistinct(): void
    {
        self::assertCount(3, OutputTarget::cases());
        self::assertNotSame(OutputTarget::Auto, OutputTarget::Stdout);
        self::assertNotSame(OutputTarget::Stdout, OutputTarget::Stderr);
        self::assertNotSame(OutputTarget::Auto, OutputTarget::Stderr);
    }
}
