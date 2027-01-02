<?php

declare(strict_types=1);

namespace Webbtj\Clico\Components;

use InvalidArgumentException;
use LogicException;
use Webbtj\Clico\Contracts\OutputInterface;
use Webbtj\Clico\Support\AnsiString;
use Webbtj\Clico\Support\Capabilities;
use Webbtj\Clico\Support\CursorGuard;

/**
 * Single-line spinner with Unicode/ASCII defaults and portable/forked modes.
 */
final class Spinner
{
    public const BRAILLE_FRAMES = ['⠋', '⠙', '⠹', '⠸', '⠼', '⠴', '⠦', '⠧', '⠇', '⠏'];

    public const ASCII_FRAMES = ['|', '/', '-', '\\'];

    public const DEFAULT_BRAILLE_INTERVAL_MS = 80;

    public const DEFAULT_ASCII_INTERVAL_MS = 120;

    public const MIN_INTERVAL_MS = 20;

    private readonly Capabilities $capabilities;

    private readonly LiveLine $liveLine;

    private readonly CursorGuard $cursorGuard;

    /** @var list<string> */
    private readonly array $frames;

    private readonly int $intervalMs;

    private string $message;

    private int $frameIndex = 0;

    private bool $started = false;

    private bool $finished = false;

    /**
     * @param array<mixed>|null $frames Custom frames; defaults to Braille or ASCII.
     */
    public function __construct(
        private readonly OutputInterface $output,
        ?Capabilities $capabilities = null,
        string $message = '',
        ?array $frames = null,
        ?int $intervalMs = null,
    ) {
        self::validateMessage($message);

        if ($capabilities === null) {
            $stream = $output->stream();
            $capabilities = Capabilities::detect(
                stream: is_resource($stream) ? $stream : null,
                isTty: $output->isInteractive(),
                width: $output->width(),
            );
        }

        $this->capabilities = $capabilities;

        if ($frames === null) {
            $unicode = $capabilities->supportsUnicode();
            $frames = $unicode ? self::BRAILLE_FRAMES : self::ASCII_FRAMES;
            $intervalMs ??= $unicode
                ? self::DEFAULT_BRAILLE_INTERVAL_MS
                : self::DEFAULT_ASCII_INTERVAL_MS;
        } else {
            $frames = self::normalizeFrames($frames);
            $intervalMs ??= self::DEFAULT_BRAILLE_INTERVAL_MS;
        }

        if ($intervalMs <= 0) {
            throw new InvalidArgumentException('Spinner speed must be greater than 0 milliseconds.');
        }

        $this->frames = $frames;
        $this->intervalMs = max(self::MIN_INTERVAL_MS, $intervalMs);
        $this->message = $message;
        $this->liveLine = new LiveLine($output, $capabilities, minIntervalMs: 0);
        $this->cursorGuard = new CursorGuard($output, $capabilities);
    }

    public function start(?string $message = null): void
    {
        if ($this->finished) {
            throw new LogicException('Cannot start a finished spinner.');
        }
        if ($message !== null) {
            self::validateMessage($message);
            $this->message = $message;
        }
        if ($this->started) {
            return;
        }

        $this->started = true;
        $this->cursorGuard->hide();
        try {
            $this->liveLine->start($this->formatFrame());
        } catch (\Throwable $exception) {
            $this->cursorGuard->restore();
            $this->started = false;

            throw $exception;
        }
    }

    public function tick(?string $message = null): string
    {
        if ($this->finished) {
            throw new LogicException('Cannot update a finished spinner.');
        }
        if ($message !== null) {
            self::validateMessage($message);
            $this->message = $message;
        }

        if (!$this->started) {
            $this->start();

            return $this->frame();
        }

        $this->frameIndex = ($this->frameIndex + 1) % count($this->frames);
        $this->liveLine->update($this->formatFrame());

        return $this->frame();
    }

    public function finish(?string $finalMessage = null): void
    {
        if ($this->finished) {
            return;
        }
        $this->finished = true;

        if (!$this->started) {
            return;
        }

        try {
            $this->liveLine->finish($finalMessage ?? $this->formatFrame());
        } finally {
            $this->cursorGuard->restore();
        }
    }

    /**
     * Runs work while a forked child animates the spinner when pcntl_fork() is available.
     *
     * Without fork support, or on non-interactive output, the work runs synchronously
     * between the spinner start and final lines.
     *
     * @template T
     *
     * @param callable(): T $work
     *
     * @return T
     */
    public function spin(callable $work, ?string $finalMessage = null): mixed
    {
        if ($this->finished) {
            throw new LogicException('Cannot spin a finished spinner.');
        }
        if (!$this->started) {
            $this->start();
        }

        if (!$this->isInteractiveMode()
            || !function_exists('pcntl_fork')
            || !function_exists('posix_kill')
            || !defined('SIGKILL')
        ) {
            return $this->runWithoutFork($work, $finalMessage);
        }

        $pid = pcntl_fork();
        if ($pid === -1) {
            return $this->runWithoutFork($work, $finalMessage);
        }

        if ($pid === 0) {
            for (;;) {
                $this->tick();
                usleep($this->intervalMs * 1000);
            }
        }

        try {
            $result = $work();
        } finally {
            posix_kill($pid, (int) constant('SIGKILL'));
            $status = 0;
            pcntl_waitpid($pid, $status);
            $this->finish($finalMessage);
        }

        return $result;
    }

    /**
     * @return list<string>
     */
    public function frames(): array
    {
        return $this->frames;
    }

    public function intervalMs(): int
    {
        return $this->intervalMs;
    }

    public function frame(): string
    {
        return $this->frames[$this->frameIndex];
    }

    /**
     * @param array<mixed> $frames
     *
     * @return list<string>
     */
    private static function normalizeFrames(array $frames): array
    {
        if ($frames === []) {
            throw new InvalidArgumentException('Spinner frames must not be empty.');
        }

        $normalized = [];
        foreach ($frames as $frame) {
            if (!is_string($frame) || $frame === '') {
                throw new InvalidArgumentException('Spinner frames must be non-empty strings.');
            }
            if (str_contains($frame, "\n") || str_contains($frame, "\r")) {
                throw new InvalidArgumentException('Spinner frames must be single-line.');
            }
            $normalized[] = $frame;
        }

        $width = AnsiString::width($normalized[0]);
        foreach ($normalized as $frame) {
            if (AnsiString::width($frame) !== $width) {
                throw new InvalidArgumentException('Spinner frames must all have the same width.');
            }
        }

        return $normalized;
    }

    private static function validateMessage(string $message): void
    {
        if (str_contains($message, "\n") || str_contains($message, "\r")) {
            throw new InvalidArgumentException('Spinner messages must be single-line.');
        }
    }

    private function formatFrame(): string
    {
        $frame = $this->frame();

        return $this->message === '' ? $frame : $frame . ' ' . $this->message;
    }

    /**
     * @template T
     *
     * @param callable(): T $work
     *
     * @return T
     */
    private function runWithoutFork(callable $work, ?string $finalMessage): mixed
    {
        try {
            return $work();
        } finally {
            $this->finish($finalMessage);
        }
    }

    private function isInteractiveMode(): bool
    {
        if ($this->capabilities->supportsVt100()) {
            return true;
        }

        return $this->capabilities->isInteractive() && $this->capabilities->isLegacyConsole();
    }
}
