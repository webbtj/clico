<?php

declare(strict_types=1);

namespace Webbtj\Clico\Support;

use InvalidArgumentException;
use RuntimeException;
use Webbtj\Clico\Contracts\OutputInterface;

/**
 * Stream-backed output that writes to STDOUT, STDERR, or an explicit stream.
 */
final class StreamOutput implements OutputInterface
{
    /** @var resource */
    private readonly mixed $stream;

    private readonly Capabilities $capabilities;

    private readonly Verbosity $verbosity;

    /**
     * @param resource|null $stream Explicit stream; overrides $target when given.
     */
    public function __construct(
        mixed $stream = null,
        OutputTarget $target = OutputTarget::Auto,
        ?Capabilities $capabilities = null,
        Verbosity $verbosity = Verbosity::Normal,
    ) {
        if ($stream === null) {
            $stream = self::resolveStream($target);
        } elseif (!is_resource($stream)) {
            throw new InvalidArgumentException('The stream must be a stream resource.');
        }

        $this->stream = $stream;
        $this->capabilities = $capabilities ?? Capabilities::detect(stream: $stream);
        $this->verbosity = $verbosity;
    }

    public function write(string $text): void
    {
        if ($text === '') {
            return;
        }

        $length = strlen($text);
        $written = 0;

        while ($written < $length) {
            $result = @fwrite($this->stream, $written === 0 ? $text : substr($text, $written));
            if ($result === false || $result === 0) {
                throw new RuntimeException('Could not write to the output stream.');
            }
            $written += $result;
        }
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

    /**
     * @return resource
     */
    public function stream(): mixed
    {
        return $this->stream;
    }

    public function verbosity(): Verbosity
    {
        return $this->verbosity;
    }

    /**
     * @return resource
     */
    private static function resolveStream(OutputTarget $target): mixed
    {
        return match ($target) {
            OutputTarget::Stdout => self::requiredStream('STDOUT'),
            OutputTarget::Stderr => self::requiredStream('STDERR'),
            OutputTarget::Auto => self::autoStream(),
        };
    }

    /**
     * @return resource
     */
    private static function requiredStream(string $name): mixed
    {
        if (!defined($name)) {
            throw new RuntimeException(sprintf('The %s stream is not available in this environment.', $name));
        }

        $stream = constant($name);
        if (!is_resource($stream)) {
            throw new RuntimeException(sprintf('The %s stream is not a valid resource.', $name));
        }

        return $stream;
    }

    /**
     * @return resource
     */
    private static function autoStream(): mixed
    {
        if (defined('STDOUT')) {
            $stdout = constant('STDOUT');
            if (is_resource($stdout)) {
                if (stream_isatty($stdout)) {
                    return $stdout;
                }
                if (defined('STDERR')) {
                    $stderr = constant('STDERR');
                    if (is_resource($stderr)) {
                        return $stderr;
                    }
                }

                return $stdout;
            }
        }

        if (defined('STDERR')) {
            $stderr = constant('STDERR');
            if (is_resource($stderr)) {
                return $stderr;
            }
        }

        throw new RuntimeException('No stdout or stderr stream is available in this environment.');
    }
}
