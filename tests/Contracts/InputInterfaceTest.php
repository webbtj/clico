<?php

declare(strict_types=1);

namespace Webbtj\Clico\Tests\Contracts;

use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use RuntimeException;
use Webbtj\Clico\Contracts\InputInterface;

final class InputInterfaceTest extends TestCase
{
    public function testDeclaresExpectedMethods(): void
    {
        $contract = new ReflectionClass(InputInterface::class);
        self::assertTrue($contract->isInterface());

        $names = array_map(
            static fn (ReflectionMethod $method): string => $method->getName(),
            $contract->getMethods(),
        );
        sort($names);

        self::assertSame(['isInteractive', 'readLine'], $names);
    }

    public function testReadLineReturnsNullableString(): void
    {
        $method = new ReflectionMethod(InputInterface::class, 'readLine');
        $type = $method->getReturnType();
        if (!$type instanceof ReflectionNamedType) {
            throw new RuntimeException('Expected a named return type.');
        }

        self::assertSame('string', $type->getName());
        self::assertTrue($type->allowsNull());
        self::assertSame(0, $method->getNumberOfParameters());
    }

    public function testIsInteractiveReturnsBool(): void
    {
        $method = new ReflectionMethod(InputInterface::class, 'isInteractive');
        $type = $method->getReturnType();
        if (!$type instanceof ReflectionNamedType) {
            throw new RuntimeException('Expected a named return type.');
        }

        self::assertSame('bool', $type->getName());
        self::assertSame(0, $method->getNumberOfParameters());
    }
}
