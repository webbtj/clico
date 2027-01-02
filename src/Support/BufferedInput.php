<?php

declare(strict_types=1);

namespace Webbtj\Clico\Support;

use InvalidArgumentException;
use Webbtj\Clico\Contracts\InputInterface;

/**
 * Scripted input for deterministic tests and examples.
 */
final class BufferedInput implements InputInterface
{
    /** @var list<string> */
    private array $lines;

    /**
     * @param array<array-key, mixed> $lines Lines returned in order; trailing CR/LF is removed on read.
     */
    public function __construct(
        array $lines = [],
        private readonly bool $interactive = true,
    ) {
        $normalized = [];
        foreach ($lines as $line) {
            if (!is_string($line)) {
                throw new InvalidArgumentException('Buffered input lines must be strings.');
            }
            $normalized[] = $line;
        }

        $this->lines = $normalized;
    }

    public function readLine(): ?string
    {
        $line = array_shift($this->lines);
        if ($line === null) {
            return null;
        }

        return rtrim($line, "\r\n");
    }

    public function isInteractive(): bool
    {
        return $this->interactive;
    }
}
