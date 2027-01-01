<?php

declare(strict_types=1);

namespace Webbtj\Clico\Contracts;

/**
 * Line-based input source.
 */
interface InputInterface
{
    /**
     * Read one line with trailing CR/LF removed.
     *
     * @return string|null The line, or null at EOF.
     */
    public function readLine(): ?string;

    /**
     * Whether the input stream is an interactive terminal.
     */
    public function isInteractive(): bool;
}
