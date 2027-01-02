<?php

declare(strict_types=1);

namespace Webbtj\Clico\Tests;

use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Webbtj\Clico\Clico;
use Webbtj\Clico\Contracts\Renderable;
use Webbtj\Clico\Support\BufferedInput;
use Webbtj\Clico\Support\BufferedOutput;
use Webbtj\Clico\Support\Capabilities;
use Webbtj\Clico\Support\ColorDepth;
use Webbtj\Clico\Support\StreamInput;
use Webbtj\Clico\Support\StreamOutput;
use Webbtj\Clico\Support\Verbosity;

final class ClicoTest extends TestCase
{
    public function testExposesInjectedCollaborators(): void
    {
        $capabilities = new Capabilities(true, ColorDepth::Ansi256, true, true, 120);
        $output = new BufferedOutput($capabilities, Verbosity::Debug);
        $input = new BufferedInput(['alpha']);

        $clico = new Clico(
            output: $output,
            input: $input,
            capabilities: $capabilities,
        );

        self::assertSame($output, $clico->output());
        self::assertSame($input, $clico->input());
        self::assertSame($capabilities, $clico->capabilities());
        self::assertSame(Verbosity::Debug, $clico->verbosity());
        self::assertTrue($clico->isInteractive());
        self::assertSame(120, $clico->width());
    }

    public function testWritesAndLinesDelegateToOutput(): void
    {
        $output = new BufferedOutput();
        $clico = new Clico(output: $output, input: new BufferedInput());

        self::assertSame($clico, $clico->write('hello'));
        self::assertSame($clico, $clico->writeln(' world'));
        self::assertSame($clico, $clico->writeln());
        self::assertSame("hello world\n\n", $output->contents());
    }

    public function testRenderWritesRenderableOutputUsingCapabilities(): void
    {
        $capabilities = new Capabilities(false, ColorDepth::Ansi16, false, true, 64);
        $output = new BufferedOutput();
        $clico = new Clico($output, new BufferedInput(), $capabilities);

        $renderable = new class implements Renderable {
            public function render(Capabilities $caps): string
            {
                return $caps->colorDepth()->name . ':' . $caps->width();
            }
        };

        self::assertSame($clico, $clico->render($renderable));
        self::assertSame('Ansi16:64', $output->contents());
    }

    public function testDefaultConstructorUsesStreamCollaborators(): void
    {
        $clico = new Clico();

        self::assertInstanceOf(StreamOutput::class, $clico->output());
        self::assertInstanceOf(StreamInput::class, $clico->input());
        self::assertSame(Verbosity::Normal, $clico->verbosity());
        self::assertSame($clico->output()->isInteractive(), $clico->isInteractive());
        self::assertSame($clico->output()->width(), $clico->width());
        self::assertSame($clico->isInteractive(), $clico->capabilities()->isInteractive());
        self::assertSame($clico->width(), $clico->capabilities()->width());
    }

    public function testDefaultOutputUsesInjectedVerbosityAndCapabilities(): void
    {
        $capabilities = new Capabilities(true, ColorDepth::TrueColor, true, true, 99);
        $clico = new Clico(
            capabilities: $capabilities,
            verbosity: Verbosity::Verbose,
        );

        self::assertSame($capabilities, $clico->capabilities());
        self::assertSame(Verbosity::Verbose, $clico->verbosity());
        self::assertSame(99, $clico->width());
    }

    public function testDerivesCapabilitiesFromOutputWhenNotProvided(): void
    {
        $output = new BufferedOutput();
        $clico = new Clico($output, new BufferedInput());

        self::assertFalse($clico->capabilities()->isInteractive());
        self::assertSame(80, $clico->capabilities()->width());
        self::assertSame(ColorDepth::None, $clico->capabilities()->colorDepth());
    }

    public function testAskReadsLineAndWritesPrompt(): void
    {
        $output = new BufferedOutput();
        $clico = new Clico(output: $output, input: new BufferedInput(['Grace']));

        self::assertSame('Grace', $clico->ask('Name'));
        self::assertSame('Name: ', $output->contents());
    }

    public function testAskReturnsNullAtEof(): void
    {
        $output = new BufferedOutput();
        $clico = new Clico(output: $output, input: new BufferedInput());

        self::assertNull($clico->ask('Name'));
        self::assertSame('Name: ', $output->contents());
    }

    public function testAskReturnsChoiceIndexOrCustomText(): void
    {
        $output = new BufferedOutput();
        $clico = new Clico(output: $output, input: new BufferedInput(['2', 'Other']));

        self::assertSame(1, $clico->ask('Pick', ['Alpha', 'Beta']));
        self::assertSame('Other', $clico->ask('Pick', ['Alpha', 'Beta'], allowCustom: true));
    }

    public function testAskPassesDefaultAndTimeout(): void
    {
        $output = new BufferedOutput();
        $clico = new Clico(output: $output, input: new BufferedInput(['']));

        self::assertSame(
            'Ada',
            $clico->ask('Name', default: 'Ada', timeoutSeconds: 1.0),
        );
        self::assertSame('Name [Ada]: ', $output->contents());
    }

    public function testHasNoMagicCallMethods(): void
    {
        $reflection = new ReflectionClass(Clico::class);

        self::assertFalse($reflection->hasMethod('__call'));
        self::assertFalse($reflection->hasMethod('__callStatic'));
    }
}
