<?php

declare(strict_types=1);

namespace Webbtj\Clico\Support;

use Webbtj\Clico\Contracts\OutputInterface;

/**
 * Hides the terminal cursor and restores it safely once.
 */
final class CursorGuard
{
    private const HIDE = "\033[?25l";

    private const SHOW = "\033[?25h";

    private readonly Capabilities $capabilities;

    private bool $hidden = false;

    private bool $restored = false;

    private bool $shutdownRegistered = false;

    private bool $signalHandlerInstalled = false;

    /** @var callable|int|null */
    private mixed $previousSignalHandler = null;

    /** @var (callable(int): void)|null */
    private mixed $windowsCtrlHandler = null;

    public function __construct(
        private readonly OutputInterface $output,
        ?Capabilities $capabilities = null,
    ) {
        if ($capabilities === null) {
            $stream = $output->stream();
            $capabilities = Capabilities::detect(
                stream: is_resource($stream) ? $stream : null,
                isTty: $output->isInteractive(),
                width: $output->width(),
            );
        }

        $this->capabilities = $capabilities;
    }

    public function hide(): void
    {
        if (!$this->supportsCursor() || $this->hidden || $this->restored) {
            return;
        }

        $this->output->write(self::HIDE);
        $this->hidden = true;
        $this->registerShutdownHandler();
        $this->registerSignalHandlers();
    }

    public function restore(): void
    {
        if (!$this->hidden) {
            return;
        }

        $this->hidden = false;
        $this->restored = true;
        $this->output->write(self::SHOW);
        $this->unregisterSignalHandlers();
    }

    public function isHidden(): bool
    {
        return $this->hidden;
    }

    private function supportsCursor(): bool
    {
        return $this->capabilities->supportsVt100();
    }

    private function registerShutdownHandler(): void
    {
        if ($this->shutdownRegistered) {
            return;
        }

        $this->shutdownRegistered = true;
        register_shutdown_function(function (): void {
            $this->restore();
        });
    }

    private function registerSignalHandlers(): void
    {
        if (function_exists('pcntl_async_signals')) {
            pcntl_async_signals(true);
        }

        if (function_exists('pcntl_signal') && function_exists('pcntl_signal_get_handler') && defined('SIGINT')) {
            $signal = (int) constant('SIGINT');
            $this->previousSignalHandler = pcntl_signal_get_handler($signal);
            $handler = function (): void {
                $this->restore();
                exit(130);
            };
            if (pcntl_signal($signal, $handler)) {
                $this->signalHandlerInstalled = true;
            }
        }

        if (function_exists('sapi_windows_set_ctrl_handler')) {
            $handler = function (int $event): void {
                $this->restore();
                exit(130);
            };
            if (sapi_windows_set_ctrl_handler($handler)) {
                $this->windowsCtrlHandler = $handler;
            }
        }
    }

    private function unregisterSignalHandlers(): void
    {
        if ($this->signalHandlerInstalled && function_exists('pcntl_signal') && defined('SIGINT')) {
            $signal = (int) constant('SIGINT');
            $previous = $this->previousSignalHandler;
            if ($previous !== null) {
                pcntl_signal($signal, $previous);
            }
            $this->signalHandlerInstalled = false;
            $this->previousSignalHandler = null;
        }

        if ($this->windowsCtrlHandler !== null && function_exists('sapi_windows_set_ctrl_handler')) {
            sapi_windows_set_ctrl_handler($this->windowsCtrlHandler, false);
            $this->windowsCtrlHandler = null;
        }
    }
}
