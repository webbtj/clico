<?php

declare(strict_types=1);

namespace Webbtj\Clico\Tests\Contracts;

use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use RuntimeException;
use Webbtj\Clico\Contracts\OutputInterface;

final class OutputInterfaceTest extends TestCase
{
    public function testDeclaresExpectedMethods(): void
    {
        $contract = new ReflectionClass(OutputInterface::class);
        self::assertTrue($contract->isInterface());

        $names = array_map(
            static fn (ReflectionMethod $method): string => $method->getName(),
            $contract->getMethods(),
        );
        sort($names);

        self::assertSame(['isInteractive', 'stream', 'verbosity', 'width', 'write', 'writeln'], $names);
    }

    public function testWriteSignature(): void
    {
        $method = new ReflectionMethod(OutputInterface::class, 'write');

        self::assertSame('void', self::returnTypeName($method));
        $parameters = $method->getParameters();
        self::assertCount(1, $parameters);
        self::assertSame('string', self::parameterTypeName($parameters[0]));
        self::assertSame('text', $parameters[0]->getName());
        self::assertFalse($parameters[0]->isOptional());
    }

    public function testWritelnSignature(): void
    {
        $method = new ReflectionMethod(OutputInterface::class, 'writeln');

        self::assertSame('void', self::returnTypeName($method));
        $parameters = $method->getParameters();
        self::assertCount(1, $parameters);
        self::assertSame('string', self::parameterTypeName($parameters[0]));
        self::assertSame('text', $parameters[0]->getName());
        self::assertTrue($parameters[0]->isOptional());
        self::assertSame('', $parameters[0]->getDefaultValue());
    }

    public function testPropertySignatures(): void
    {
        self::assertSame('bool', self::returnTypeName(new ReflectionMethod(OutputInterface::class, 'isInteractive')));
        self::assertSame(0, (new ReflectionMethod(OutputInterface::class, 'isInteractive'))->getNumberOfParameters());
        self::assertSame('int', self::returnTypeName(new ReflectionMethod(OutputInterface::class, 'width')));
        self::assertSame(0, (new ReflectionMethod(OutputInterface::class, 'width'))->getNumberOfParameters());
        self::assertSame('mixed', self::returnTypeName(new ReflectionMethod(OutputInterface::class, 'stream')));
        self::assertSame(0, (new ReflectionMethod(OutputInterface::class, 'stream'))->getNumberOfParameters());
        self::assertSame(
            'Webbtj\\Clico\\Support\\Verbosity',
            self::returnTypeName(new ReflectionMethod(OutputInterface::class, 'verbosity')),
        );
        self::assertSame(0, (new ReflectionMethod(OutputInterface::class, 'verbosity'))->getNumberOfParameters());
    }

    private static function returnTypeName(ReflectionMethod $method): string
    {
        $type = $method->getReturnType();
        if (!$type instanceof ReflectionNamedType) {
            throw new RuntimeException('Expected a named return type.');
        }

        return $type->getName();
    }

    private static function parameterTypeName(ReflectionParameter $parameter): string
    {
        $type = $parameter->getType();
        if (!$type instanceof ReflectionNamedType) {
            throw new RuntimeException('Expected a named parameter type.');
        }

        return $type->getName();
    }
}
