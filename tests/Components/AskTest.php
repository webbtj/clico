<?php

declare(strict_types=1);

namespace Webbtj\Clico\Tests\Components;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Webbtj\Clico\Components\Ask;
use Webbtj\Clico\Contracts\InputInterface;
use Webbtj\Clico\Support\BufferedInput;
use Webbtj\Clico\Support\BufferedOutput;

final class AskTest extends TestCase
{
    public function testWritesQuestionAndReturnsLine(): void
    {
        $output = new BufferedOutput();
        $ask = new Ask($output, new BufferedInput(['Ada']));

        self::assertSame('Ada', $ask->ask('Name'));
        self::assertSame('Name: ', $output->contents());
    }

    public function testReadsLinesInOrder(): void
    {
        $output = new BufferedOutput();
        $ask = new Ask($output, new BufferedInput(['first', "second\r\n"]));

        self::assertSame('first', $ask->ask('One'));
        self::assertSame('second', $ask->ask('Two'));
        self::assertSame('One: Two: ', $output->contents());
    }

    public function testReturnsNullAtEofWithoutDefault(): void
    {
        $output = new BufferedOutput();
        $ask = new Ask($output, new BufferedInput());

        self::assertNull($ask->ask('Name'));
        self::assertSame('Name: ', $output->contents());
    }

    public function testReadsThroughInputInterface(): void
    {
        $output = new BufferedOutput();
        $input = new class implements InputInterface {
            /** @var list<string> */
            private array $lines = ['value-1', 'value-2'];

            public function readLine(): ?string
            {
                return array_shift($this->lines);
            }

            public function isInteractive(): bool
            {
                return false;
            }
        };

        $ask = new Ask($output, $input);

        self::assertSame('value-1', $ask->ask('First'));
        self::assertSame('value-2', $ask->ask('Second'));
        self::assertSame('First: Second: ', $output->contents());
    }

    public function testRendersChoicesAndReturnsZeroBasedIndex(): void
    {
        $output = new BufferedOutput();
        $ask = new Ask($output, new BufferedInput(["2\r\n"]));

        self::assertSame(1, $ask->ask('Pick a color', ['Red', 'Blue']));
        self::assertSame(
            "Pick a color:\n  1) Red\n  2) Blue\nChoice: ",
            $output->contents(),
        );
    }

    public function testAcceptsFirstAndLastChoiceNumbers(): void
    {
        $output = new BufferedOutput();
        $ask = new Ask($output, new BufferedInput(['1', '3']));

        self::assertSame(0, $ask->ask('Pick', ['A', 'B', 'C']));
        self::assertSame(2, $ask->ask('Pick', ['A', 'B', 'C']));
    }

    public function testAllowCustomReturnsFreeText(): void
    {
        $output = new BufferedOutput();
        $ask = new Ask($output, new BufferedInput(['Green']));

        self::assertSame('Green', $ask->ask('Pick a color', ['Red', 'Blue'], allowCustom: true));
        self::assertStringEndsWith('Choice or text: ', $output->contents());
    }

    public function testValidChoiceNumberWinsOverAllowCustom(): void
    {
        $output = new BufferedOutput();
        $ask = new Ask($output, new BufferedInput(['2']));

        self::assertSame(1, $ask->ask('Pick a color', ['Red', 'Blue'], allowCustom: true));
    }

    public function testUnmatchedNumberIsCustomTextWhenAllowed(): void
    {
        $output = new BufferedOutput();
        $ask = new Ask($output, new BufferedInput(['3']));

        self::assertSame('3', $ask->ask('Pick a color', ['Red', 'Blue'], allowCustom: true));
    }

    public function testInteractiveInvalidChoiceRetriesUntilValid(): void
    {
        $output = new BufferedOutput();
        $ask = new Ask($output, new BufferedInput(['bad', '2']));

        self::assertSame(1, $ask->ask('Pick', ['Red', 'Blue']));
        self::assertSame(
            "Pick:\n  1) Red\n  2) Blue\nChoice: Please enter a number between 1 and 2.\nChoice: ",
            $output->contents(),
        );
    }

    public function testInteractiveInvalidChoiceThenEofReturnsDefault(): void
    {
        $output = new BufferedOutput();
        $ask = new Ask($output, new BufferedInput(['bad']));

        self::assertSame(0, $ask->ask('Pick', ['Red', 'Blue'], default: 0));
        self::assertStringEndsWith("Choice [1]: ", $output->contents());
    }

    public function testInteractiveChoiceRetriesMultipleInvalidInputs(): void
    {
        $output = new BufferedOutput();
        $ask = new Ask($output, new BufferedInput(['bad', '0', '3', '2']));

        self::assertSame(1, $ask->ask('Pick', ['Red', 'Blue']));
        self::assertSame(
            3,
            substr_count($output->contents(), 'Please enter a number between 1 and 2.'),
        );
    }

    public function testNonInteractiveTextReadsLine(): void
    {
        $output = new BufferedOutput();
        $ask = new Ask($output, new BufferedInput(["Ada\r\n"], interactive: false));

        self::assertSame('Ada', $ask->ask('Name'));
        self::assertSame('Name: ', $output->contents());
    }

    public function testNonInteractiveInvalidChoiceThrows(): void
    {
        $output = new BufferedOutput();
        $ask = new Ask($output, new BufferedInput(['bad'], interactive: false));

        $this->expectException(InvalidArgumentException::class);
        $ask->ask('Pick', ['Red', 'Blue']);
    }

    public function testNonInteractiveChoiceReadsValidNumber(): void
    {
        $output = new BufferedOutput();
        $ask = new Ask($output, new BufferedInput(['2'], interactive: false));

        self::assertSame(1, $ask->ask('Pick', ['Red', 'Blue']));
    }

    public function testNormalizesCrlfFromInputInterface(): void
    {
        $output = new BufferedOutput();
        $input = new class implements InputInterface {
            /** @var list<string> */
            private array $lines = ['Ada', "Grace\r\n"];

            public function readLine(): ?string
            {
                return array_shift($this->lines);
            }

            public function isInteractive(): bool
            {
                return true;
            }
        };
        $ask = new Ask($output, $input);

        self::assertSame('Ada', $ask->ask('First'));
        self::assertSame('Grace', $ask->ask('Second'));
    }

    public function testTextDefaultIsReturnedOnEmptyLine(): void
    {
        $output = new BufferedOutput();
        $ask = new Ask($output, new BufferedInput(['']));

        self::assertSame('Ada', $ask->ask('Name', default: 'Ada'));
        self::assertSame('Name [Ada]: ', $output->contents());
    }

    public function testTextDefaultIsReturnedAtEof(): void
    {
        $output = new BufferedOutput();
        $ask = new Ask($output, new BufferedInput());

        self::assertSame('Ada', $ask->ask('Name', default: 'Ada'));
    }

    public function testChoiceDefaultIndexIsReturnedOnEmptyLine(): void
    {
        $output = new BufferedOutput();
        $ask = new Ask($output, new BufferedInput(['']));

        self::assertSame(1, $ask->ask('Pick a color', ['Red', 'Blue'], default: 1));
        self::assertStringEndsWith("Choice [2]: ", $output->contents());
    }

    public function testChoiceDefaultTextIsReturnedWithAllowCustom(): void
    {
        $output = new BufferedOutput();
        $ask = new Ask($output, new BufferedInput(['']));

        self::assertSame(
            'Green',
            $ask->ask('Pick a color', ['Red', 'Blue'], allowCustom: true, default: 'Green'),
        );
        self::assertStringEndsWith("Choice or text [Green]: ", $output->contents());
    }

    public function testRejectsIntDefaultForTextPrompt(): void
    {
        $output = new BufferedOutput();
        $ask = new Ask($output, new BufferedInput(['']));

        $this->expectException(InvalidArgumentException::class);
        $ask->ask('Name', default: 1);
    }

    public function testRejectsOutOfRangeChoiceDefault(): void
    {
        $output = new BufferedOutput();
        $ask = new Ask($output, new BufferedInput(['']));

        $this->expectException(InvalidArgumentException::class);
        $ask->ask('Pick', ['Red', 'Blue'], default: 2);
    }

    public function testRejectsStringDefaultWithoutAllowCustom(): void
    {
        $output = new BufferedOutput();
        $ask = new Ask($output, new BufferedInput(['']));

        $this->expectException(InvalidArgumentException::class);
        $ask->ask('Pick', ['Red', 'Blue'], default: 'Green');
    }

    public function testRejectsNonPositiveTimeout(): void
    {
        $output = new BufferedOutput();
        $ask = new Ask($output, new BufferedInput(['Ada']));

        $this->expectException(InvalidArgumentException::class);
        $ask->ask('Name', timeoutSeconds: 0.0);
    }

    public function testAcceptsPositiveTimeoutWithBufferedInput(): void
    {
        $output = new BufferedOutput();
        $ask = new Ask($output, new BufferedInput(['Ada']));

        self::assertSame('Ada', $ask->ask('Name', timeoutSeconds: 1.0));
    }

    public function testRejectsNonStringChoices(): void
    {
        $output = new BufferedOutput();
        $ask = new Ask($output, new BufferedInput(['1']));

        $this->expectException(InvalidArgumentException::class);
        /** @var array<array-key, mixed> $choices */
        $choices = ['Red', 2];
        $ask->ask('Pick a color', $choices);
    }
}
