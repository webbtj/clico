<?php

declare(strict_types=1);

namespace Webbtj\Clico\Contracts;

use Webbtj\Clico\Support\Verbosity;

/**
 * Destination for text output and its terminal properties.
 */
interface OutputInterface
{
    /**
     * Write text without a trailing newline.
     */
    public function write(string $text): void;

    /**
     * Write text followed by a line ending.
     */
    public function writeln(string $text = ''): void;

    /**
     * Whether the output stream is an interactive terminal.
     */
    public function isInteractive(): bool;

    /**
     * Usable terminal width in columns.
     */
    public function width(): int;

    /**
     * Underlying stream resource, when the output is stream-backed.
     *
     * @return resource|null
     */
    public function stream(): mixed;

    /**
     * Active verbosity tier.
     */
    public function verbosity(): Verbosity;
}
