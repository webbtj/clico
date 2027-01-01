<?php

declare(strict_types=1);

namespace Webbtj\Clico\Tests\Contracts;

use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use RuntimeException;
use Webbtj\Clico\Contracts\Renderable;
use Webbtj\Clico\Support\Capabilities;

final class RenderableTest extends TestCase
{
    public function testDeclaresRenderMethod(): void
    {
        $contract = new ReflectionClass(Renderable::class);
        self::assertTrue($contract->isInterface());

        $method = new ReflectionMethod(Renderable::class, 'render');
        $returnType = $method->getReturnType();
        if (!$returnType instanceof ReflectionNamedType) {
            throw new RuntimeException('Expected a named return type.');
        }
        self::assertSame('string', $returnType->getName());

        $parameters = $method->getParameters();
        self::assertCount(1, $parameters);
        $parameterType = $parameters[0]->getType();
        if (!$parameterType instanceof ReflectionNamedType) {
            throw new RuntimeException('Expected a named parameter type.');
        }
        self::assertSame('Webbtj\\Clico\\Support\\Capabilities', $parameterType->getName());
        self::assertSame('caps', $parameters[0]->getName());
    }

    public function testContractCanBeImplemented(): void
    {
        $renderable = new class implements Renderable {
            public function render(Capabilities $caps): string
            {
                return (string) $caps->width();
            }
        };

        $caps = Capabilities::detect(env: ['COLUMNS' => '42'], isTty: false);

        self::assertSame('42', $renderable->render($caps));
    }
}
