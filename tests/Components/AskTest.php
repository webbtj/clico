<?php

declare(strict_types=1);

namespace Webbtj\Clico\Tests\Components;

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

    public function testReturnsNullAtEof(): void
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
}
