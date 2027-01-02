<?php

declare(strict_types=1);

namespace Webbtj\Clico\Support;

use Webbtj\Clico\Contracts\OutputInterface;

/**
 * In-memory output for deterministic tests and examples.
 */
final class BufferedOutput implements OutputInterface
{
    private readonly Capabilities $capabilities;

    private readonly Verbosity $verbosity;

    private string $contents = '';

    public function __construct(
        ?Capabilities $capabilities = null,
        Verbosity $verbosity = Verbosity::Normal,
    ) {
        $this->capabilities = $capabilities ?? Capabilities::detect(env: [], isTty: false);
        $this->verbosity = $verbosity;
    }

    public function write(string $text): void
    {
        $this->contents .= $text;
    }

    public function writeln(string $text = ''): void
    {
        $this->write($text . "\n");
    }

    public function isInteractive(): bool
    {
        return $this->capabilities->isInteractive();
    }

    public function width(): int
    {
        return $this->capabilities->width();
    }

    public function stream(): mixed
    {
        return null;
    }

    public function verbosity(): Verbosity
    {
        return $this->verbosity;
    }

    /**
     * All text written so far.
     */
    public function contents(): string
    {
        return $this->contents;
    }

    /**
     * Remove all recorded text.
     */
    public function clear(): void
    {
        $this->contents = '';
    }
}
