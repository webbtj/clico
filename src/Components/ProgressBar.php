<?php

declare(strict_types=1);

namespace Webbtj\Clico\Components;

use InvalidArgumentException;
use LogicException;
use Webbtj\Clico\Contracts\OutputInterface;
use Webbtj\Clico\Support\Capabilities;

/**
 * Single-line progress bar with Unicode/ASCII bars and safe fallbacks.
 */
final class ProgressBar
{
    private const DEFAULT_BAR_WIDTH = 20;

    private const DEFAULT_MILESTONE_STEP = 10;

    private const DEFAULT_MIN_INTERVAL_MS = 33;

    private readonly Capabilities $capabilities;

    private readonly LiveLine $liveLine;

    private readonly int $barWidth;

    private int $current = 0;

    private bool $started = false;

    private bool $finished = false;

    private int $lastMilestoneBucket = 0;

    public function __construct(
        private readonly OutputInterface $output,
        private readonly int $total,
        ?Capabilities $capabilities = null,
        private readonly string $label = '',
        ?int $barWidth = null,
        private readonly int $milestoneStep = self::DEFAULT_MILESTONE_STEP,
        int $minIntervalMs = self::DEFAULT_MIN_INTERVAL_MS,
    ) {
        if ($total < 1) {
            throw new InvalidArgumentException('Progress total must be at least 1.');
        }

        $barWidth ??= self::DEFAULT_BAR_WIDTH;
        if ($barWidth < 1) {
            throw new InvalidArgumentException('Progress bar width must be at least 1.');
        }
        $this->barWidth = $barWidth;

        if ($milestoneStep < 1 || $milestoneStep > 100) {
            throw new InvalidArgumentException('Progress milestone step must be between 1 and 100.');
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
        $this->liveLine = new LiveLine($output, $capabilities, $minIntervalMs);
    }

    public function advance(int $step = 1): void
    {
        if ($this->finished) {
            throw new LogicException('Cannot update a finished progress bar.');
        }
        if ($step < 1) {
            throw new InvalidArgumentException('Progress step must be at least 1.');
        }

        $this->ensureStarted();
        $this->current = min($this->total, $this->current + $step);
        $this->renderUpdate();
    }

    public function setCurrent(int $current): void
    {
        if ($this->finished) {
            throw new LogicException('Cannot update a finished progress bar.');
        }
        if ($current < 0 || $current > $this->total) {
            throw new InvalidArgumentException('Progress value must be between 0 and the total.');
        }

        $this->ensureStarted();
        $this->current = $current;
        $this->renderUpdate();
    }

    public function finish(): void
    {
        if ($this->finished) {
            return;
        }

        $this->ensureStarted();
        $this->finished = true;
        $this->current = $this->total;
        $this->liveLine->finish($this->formatFrame());
    }

    private function ensureStarted(): void
    {
        if ($this->started) {
            return;
        }

        $this->started = true;
        $this->liveLine->start($this->formatFrame());
    }

    private function renderUpdate(): void
    {
        $frame = $this->formatFrame();

        if ($this->isNonTtyFallback()) {
            $percent = $this->percent();
            $bucket = intdiv($percent, $this->milestoneStep);
            if ($percent < 100 && $bucket > $this->lastMilestoneBucket) {
                $this->lastMilestoneBucket = $bucket;
                $this->output->writeln($frame);
            }

            return;
        }

        $this->liveLine->update($frame);
    }

    private function formatFrame(): string
    {
        $prefix = $this->label === '' ? '' : $this->label . ' ';

        return sprintf(
            '%s[%s] %d%% (%d/%d)',
            $prefix,
            $this->renderBar(),
            $this->percent(),
            $this->current,
            $this->total,
        );
    }

    private function renderBar(): string
    {
        $filled = intdiv($this->current * $this->barWidth, $this->total);
        $filled = max(0, min($this->barWidth, $filled));

        if ($this->capabilities->supportsUnicode()) {
            $full = '█';
            $empty = '░';
        } else {
            $full = '#';
            $empty = '-';
        }

        return str_repeat($full, $filled) . str_repeat($empty, $this->barWidth - $filled);
    }

    private function percent(): int
    {
        return intdiv($this->current * 100, $this->total);
    }

    private function isNonTtyFallback(): bool
    {
        if ($this->capabilities->supportsVt100()) {
            return false;
        }

        return !($this->capabilities->isInteractive() && $this->capabilities->isLegacyConsole());
    }
}
