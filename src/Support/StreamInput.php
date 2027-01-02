<?php

declare(strict_types=1);

namespace Webbtj\Clico\Support;

use InvalidArgumentException;
use RuntimeException;
use Webbtj\Clico\Contracts\InputInterface;

/**
 * Line-based input from STDIN or an explicit stream.
 */
final class StreamInput implements InputInterface
{
    /** @var resource */
    private readonly mixed $stream;

    private readonly Capabilities $capabilities;

    /**
     * @param resource|null $stream Explicit stream; defaults to STDIN.
     */
    public function __construct(mixed $stream = null, ?Capabilities $capabilities = null)
    {
        if ($stream === null) {
            if (!defined('STDIN')) {
                throw new RuntimeException('The STDIN stream is not available in this environment.');
            }
            $stream = constant('STDIN');
        }

        if (!is_resource($stream)) {
            throw new InvalidArgumentException('The stream must be a stream resource.');
        }

        $this->stream = $stream;
        $this->capabilities = $capabilities ?? Capabilities::detect(stream: $stream);
    }

    public function readLine(): ?string
    {
        $line = fgets($this->stream);
        if ($line === false) {
            return null;
        }

        return rtrim($line, "\r\n");
    }

    public function isInteractive(): bool
    {
        return $this->capabilities->isInteractive();
    }
}
