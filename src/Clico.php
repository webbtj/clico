<?php

declare(strict_types=1);

namespace Webbtj\Clico;

use Webbtj\Clico\Components\Ask;
use Webbtj\Clico\Contracts\InputInterface;
use Webbtj\Clico\Contracts\OutputInterface;
use Webbtj\Clico\Contracts\Renderable;
use Webbtj\Clico\Support\Capabilities;
use Webbtj\Clico\Support\OutputTarget;
use Webbtj\Clico\Support\StreamInput;
use Webbtj\Clico\Support\StreamOutput;
use Webbtj\Clico\Support\Verbosity;

/**
 * Thin typed facade over Clico's output, input, and capability subsystems.
 */
final class Clico
{
    private readonly OutputInterface $output;

    private readonly InputInterface $input;

    private readonly Capabilities $capabilities;

    public function __construct(
        ?OutputInterface $output = null,
        ?InputInterface $input = null,
        ?Capabilities $capabilities = null,
        Verbosity $verbosity = Verbosity::Normal,
        OutputTarget $target = OutputTarget::Auto,
    ) {
        $output ??= new StreamOutput(
            target: $target,
            capabilities: $capabilities,
            verbosity: $verbosity,
        );

        if ($capabilities === null) {
            $stream = $output->stream();
            $capabilities = Capabilities::detect(
                stream: is_resource($stream) ? $stream : null,
                isTty: $output->isInteractive(),
                width: $output->width(),
            );
        }

        $this->output = $output;
        $this->input = $input ?? new StreamInput();
        $this->capabilities = $capabilities;
    }

    public function output(): OutputInterface
    {
        return $this->output;
    }

    public function input(): InputInterface
    {
        return $this->input;
    }

    public function capabilities(): Capabilities
    {
        return $this->capabilities;
    }

    public function verbosity(): Verbosity
    {
        return $this->output->verbosity();
    }

    public function isInteractive(): bool
    {
        return $this->output->isInteractive();
    }

    public function width(): int
    {
        return $this->output->width();
    }

    public function write(string $text): self
    {
        $this->output->write($text);

        return $this;
    }

    public function writeln(string $text = ''): self
    {
        $this->output->writeln($text);

        return $this;
    }

    public function render(Renderable $renderable): self
    {
        $this->output->write($renderable->render($this->capabilities));

        return $this;
    }

    /**
     * @param array<array-key, string> $choices
     *
     * @return string|int|null
     */
    public function ask(
        string $question,
        array $choices = [],
        bool $allowCustom = false,
        string|int|null $default = null,
        ?float $timeoutSeconds = null,
    ): string|int|null {
        return (new Ask($this->output, $this->input))->ask(
            $question,
            $choices,
            $allowCustom,
            $default,
            $timeoutSeconds,
        );
    }
}
