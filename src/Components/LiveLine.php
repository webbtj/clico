<?php

declare(strict_types=1);

namespace Webbtj\Clico\Components;

use Closure;
use InvalidArgumentException;
use Webbtj\Clico\Contracts\OutputInterface;
use Webbtj\Clico\Support\AnsiString;
use Webbtj\Clico\Support\Capabilities;

/**
 * Single-line live redraw helper with capability fallbacks.
 */
final class LiveLine
{
    private const CLEAR_LINE = "\r\033[2K";

    private const DEFAULT_MIN_INTERVAL_MS = 33;

    private readonly Capabilities $capabilities;

    /** @var (callable(): int) */
    private readonly mixed $clock;

    private readonly int $minIntervalNanos;

    private bool $started = false;

    private bool $finished = false;

    private bool $hasFrame = false;

    private string $frame = '';

    private int $previousWidth = 0;

    private int $lastDrawAt = 0;

    /**
     * @param (callable(): int)|null $clock Nanosecond clock; defaults to hrtime(true).
     */
    public function __construct(
        private readonly OutputInterface $output,
        ?Capabilities $capabilities = null,
        int $minIntervalMs = self::DEFAULT_MIN_INTERVAL_MS,
        ?callable $clock = null,
    ) {
        if ($minIntervalMs < 0) {
            throw new InvalidArgumentException('The minimum redraw interval must be 0 or more milliseconds.');
        }

        if ($capabilities === null) {
            $stream = $output->stream();
            $capabilities = Capabilities::detect(
                stream: is_resource($stream) ? $stream : null,
                isTty: $output->isInteractive(),
                width: $output->width(),
            );
        }

        $this->capabilities = $capabilities;
        $this->minIntervalNanos = $minIntervalMs * 1_000_000;
        $this->clock = $clock === null
            ? static fn (): int => hrtime(true)
            : Closure::fromCallable($clock);
    }

    public function start(string $text): void
    {
        if ($this->finished) {
            return;
        }
        if ($this->started) {
            $this->update($text);

            return;
        }

        $this->started = true;
        $this->frame = $text;
        $this->hasFrame = true;

        if (!$this->isInteractiveMode()) {
            $this->output->writeln($this->formatFrame($text));
            $this->lastDrawAt = $this->now();

            return;
        }

        $this->drawInteractive($text);
        $this->lastDrawAt = $this->now();
    }

    public function update(string $text): void
    {
        if ($this->finished) {
            return;
        }
        if (!$this->started) {
            $this->start($text);

            return;
        }

        $this->frame = $text;
        $this->hasFrame = true;

        if (!$this->isInteractiveMode()) {
            return;
        }

        $now = $this->now();
        if ($this->minIntervalNanos > 0 && $now - $this->lastDrawAt < $this->minIntervalNanos) {
            return;
        }

        $this->lastDrawAt = $now;
        $this->drawInteractive($text);
    }

    public function finish(?string $text = null): void
    {
        if ($this->finished) {
            return;
        }

        if ($text !== null) {
            $this->frame = $text;
            $this->hasFrame = true;
        }

        $this->finished = true;
        if (!$this->hasFrame) {
            return;
        }

        $frame = $this->formatFrame($this->frame);

        if (!$this->isInteractiveMode()) {
            $this->output->writeln($frame);

            return;
        }

        if ($this->isVt100()) {
            $this->output->write(self::CLEAR_LINE . $frame . "\n");

            return;
        }

        $padding = max(0, $this->previousWidth - AnsiString::width($frame));
        $this->output->write("\r" . $frame . str_repeat(' ', $padding) . "\n");
    }

    private function drawInteractive(string $text): void
    {
        $frame = $this->formatFrame($text);
        $visible = AnsiString::width($frame);

        if ($this->isVt100()) {
            $this->output->write(self::CLEAR_LINE . $frame);
        } else {
            $padding = max(0, $this->previousWidth - $visible);
            $this->output->write("\r" . $frame . str_repeat(' ', $padding));
        }

        $this->previousWidth = $visible;
    }

    private function formatFrame(string $text): string
    {
        if (str_contains($text, "\n") || str_contains($text, "\r")) {
            throw new InvalidArgumentException('LiveLine frames must be single-line.');
        }

        $maxWidth = max(0, $this->output->width() - 1);
        if ($maxWidth === 0) {
            return '';
        }

        return AnsiString::truncate($text, $maxWidth);
    }

    private function isInteractiveMode(): bool
    {
        return $this->isVt100() || $this->isLegacy();
    }

    private function isVt100(): bool
    {
        return $this->capabilities->supportsVt100();
    }

    private function isLegacy(): bool
    {
        return !$this->capabilities->supportsVt100()
            && $this->capabilities->isInteractive()
            && $this->capabilities->isLegacyConsole();
    }

    private function now(): int
    {
        return ($this->clock)();
    }
}
