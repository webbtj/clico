<?php

declare(strict_types=1);

namespace Webbtj\Clico\Tests\Support;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Webbtj\Clico\Support\CursorGuard;
use Webbtj\Clico\Support\BufferedOutput;
use Webbtj\Clico\Support\Capabilities;
use Webbtj\Clico\Support\ColorDepth;

final class CursorGuardTest extends TestCase
{
    public function testHideAndRestoreWriteCursorSequencesOnce(): void
    {
        $output = new BufferedOutput();
        $guard = new CursorGuard($output, self::capabilities(vt100: true));

        $guard->hide();
        $guard->hide();
        self::assertTrue($guard->isHidden());

        $guard->restore();
        $guard->restore();
        self::assertFalse($guard->isHidden());

        self::assertSame("\033[?25l\033[?25h", $output->contents());
    }

    public function testRestoreBeforeHideDoesNothing(): void
    {
        $output = new BufferedOutput();
        $guard = new CursorGuard($output, self::capabilities(vt100: true));

        $guard->restore();

        self::assertSame('', $output->contents());
    }

    public function testHideAfterRestoreDoesNothing(): void
    {
        $output = new BufferedOutput();
        $guard = new CursorGuard($output, self::capabilities(vt100: true));

        $guard->hide();
        $guard->restore();
        $guard->hide();

        self::assertSame("\033[?25l\033[?25h", $output->contents());
    }

    public function testNonInteractiveOutputWritesNothing(): void
    {
        $output = new BufferedOutput();
        $guard = new CursorGuard($output, self::capabilities(vt100: false, interactive: false));

        $guard->hide();
        $guard->restore();

        self::assertFalse($guard->isHidden());
        self::assertSame('', $output->contents());
    }

    public function testLegacyConsoleWritesNothing(): void
    {
        $output = new BufferedOutput();
        $capabilities = new Capabilities(true, ColorDepth::None, false, true, 80, legacyConsole: true);
        $guard = new CursorGuard($output, $capabilities);

        $guard->hide();
        $guard->restore();

        self::assertFalse($guard->isHidden());
        self::assertSame('', $output->contents());
    }

    public function testRegistersAndRestoresSigintHandlerWhenAvailable(): void
    {
        if (!function_exists('pcntl_signal') || !function_exists('pcntl_signal_get_handler') || !defined('SIGINT')) {
            self::markTestSkipped('pcntl signal handling is not available.');
        }

        $signal = (int) constant('SIGINT');

        $output = new BufferedOutput();
        $guard = new CursorGuard($output, self::capabilities(vt100: true));
        $previous = pcntl_signal_get_handler($signal);

        $guard->hide();
        $installed = pcntl_signal_get_handler($signal);
        self::assertNotSame($previous, $installed);

        $guard->restore();
        self::assertSame($previous, pcntl_signal_get_handler($signal));
        self::assertSame("\033[?25l\033[?25h", $output->contents());
    }

    public function testShutdownHandlerRestoresCursorInSubprocess(): void
    {
        if (!function_exists('proc_open')) {
            self::markTestSkipped('proc_open is not available.');
        }

        $code = <<<'PHP'
require 'vendor/autoload.php';
$caps = new \Webbtj\Clico\Support\Capabilities(true, \Webbtj\Clico\Support\ColorDepth::None, true, true, 80);
$out = new \Webbtj\Clico\Support\StreamOutput(STDOUT, capabilities: $caps);
$guard = new \Webbtj\Clico\Support\CursorGuard($out, $caps);
$guard->hide();
PHP;

        self::assertSame("\033[?25l\033[?25h", self::runPhp($code));
    }

    private static function capabilities(bool $vt100, bool $interactive = true): Capabilities
    {
        return new Capabilities($interactive, ColorDepth::None, $vt100, true, 80);
    }

    private static function runPhp(string $code): string
    {
        $process = proc_open(
            [PHP_BINARY, '-r', $code],
            [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes,
            dirname(__DIR__, 2),
        );
        if (!is_resource($process)) {
            throw new RuntimeException('Could not start PHP subprocess.');
        }

        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        if ($exitCode !== 0) {
            throw new RuntimeException('PHP subprocess failed: ' . ($stderr === false ? '' : $stderr));
        }

        return $stdout === false ? '' : $stdout;
    }
}
