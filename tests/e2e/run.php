<?php

declare(strict_types=1);

namespace Webbtj\Clico\Tests\E2e;

use RuntimeException;
use Throwable;

/**
 * Runs Clico's real-PTY fixtures through the standalone tui-test CLI.
 */
final class E2eRunner
{
    private const TIMEOUT_MS = '5000';

    private readonly string $tuiTest;

    private readonly string $root;

    private readonly string $artifacts;

    private readonly string $php;

    private readonly string $sessionPrefix;

    private int $passed = 0;

    private int $failed = 0;

    public function __construct()
    {
        $this->root = dirname(__DIR__, 2);
        $this->php = PHP_BINARY;
        $this->tuiTest = self::env('TUI_TEST_BIN') ?? 'tui-test';
        $this->artifacts = self::env('CLICO_TUI_ARTIFACTS') ?? $this->root . '/traces';
        $this->ensureDir($this->artifacts);

        $pid = getmypid();
        $this->sessionPrefix = 'clico-e2e-' . ($pid === false ? 0 : $pid);
    }

    public function run(): int
    {
        $this->runScenario('capabilities-pty', $this->scenarioCapabilities(...));
        $this->runScenario('style-color', $this->scenarioStyleColor(...));
        $this->runScenario('style-no-color', $this->scenarioStyleNoColor(...));
        $this->runScenario('capabilities-fallback', $this->scenarioCapabilitiesFallback(...));
        $this->runScenario('ask-pty', $this->scenarioAsk(...));
        $this->runScenario('live-line-narrow', $this->scenarioLiveLineNarrow(...));
        $this->runScenario('progress-pty', $this->scenarioProgress(...));
        $this->runScenario('spinner-pty', $this->scenarioSpinner(...));
        $this->runScenario('cursor-interrupt', $this->scenarioCursorInterrupt(...));
        $this->checkPipedNonTty();

        echo sprintf(
            "\n%d passed, %d failed. Artifacts: %s\n",
            $this->passed,
            $this->failed,
            $this->artifacts,
        );

        return $this->failed === 0 ? 0 : 1;
    }

    private function scenarioCapabilities(string $session, string $context, string $dir): void
    {
        $this->launch($session, $context, 'capabilities.php');
        $this->waitExit($session, $context);
        $this->expectText($session, $context, 'CAPABILITIES_START');
        $this->expectText($session, $context, 'interactive=yes');
        $this->expectText($session, $context, 'vt100=yes');
        $this->expectText($session, $context, 'legacy=no');
        $this->expectText($session, $context, 'unicode=yes');
        $this->expectText($session, $context, 'width=40');
        $this->expectText($session, $context, 'CAPABILITIES_END');
        $this->screenshot($session, $context, $dir);
    }

    private function scenarioStyleColor(string $session, string $context, string $dir): void
    {
        $this->launch($session, $context, 'style.php', ['FORCE_COLOR' => '3']);
        $this->waitExit($session, $context);
        $this->expectText($session, $context, 'depth=TrueColor');
        $this->expectText($session, $context, 'RED', ['--fg', '1', '--bold']);
        $this->expectText($session, $context, 'INDEXED', ['--fg', '196']);
        $this->expectText($session, $context, 'RGB', ['--fg', '#0c2238']);
        $this->screenshot($session, $context, $dir);
    }

    private function scenarioStyleNoColor(string $session, string $context, string $dir): void
    {
        $this->launch($session, $context, 'style.php', [
            'NO_COLOR' => '1',
            'FORCE_COLOR' => '3',
        ]);
        $this->waitExit($session, $context);
        $this->expectText($session, $context, 'depth=None');
        $this->expectText($session, $context, 'RED', ['--fg', 'default', '--bold=false']);
        $this->expectText($session, $context, 'INDEXED', ['--fg', 'default']);
        $this->expectText($session, $context, 'RGB', ['--fg', 'default']);
        $this->screenshot($session, $context, $dir);
    }

    private function scenarioCapabilitiesFallback(string $session, string $context, string $dir): void
    {
        $this->launch($session, $context, 'capabilities.php', [
            'CLICO_FORCE_LEGACY_CONSOLE' => '1',
            'CLICO_ASCII_ONLY' => '1',
            'NO_COLOR' => '1',
            'TERM' => 'dumb',
        ]);
        $this->waitExit($session, $context);
        $this->expectText($session, $context, 'interactive=yes');
        $this->expectText($session, $context, 'vt100=no');
        $this->expectText($session, $context, 'legacy=yes');
        $this->expectText($session, $context, 'unicode=no');
        $this->expectText($session, $context, 'depth=None');
        $this->expectText($session, $context, 'width=40');
        $this->screenshot($session, $context, $dir);
    }

    private function scenarioAsk(string $session, string $context, string $dir): void
    {
        $this->launch($session, $context, 'ask.php');
        $this->waitText($session, $context, 'Name [Ada]:');
        $this->must($session, $context, ['submit', 'Grace']);
        $this->waitText($session, $context, 'Choice [2]:');
        $this->must($session, $context, ['submit', '3']);
        $this->waitExit($session, $context);
        $this->expectText($session, $context, 'ASK_NAME=Grace');
        $this->expectText($session, $context, 'ASK_CHOICE=2');
        $this->screenshot($session, $context, $dir);
    }

    private function scenarioLiveLineNarrow(string $session, string $context, string $dir): void
    {
        $this->launch($session, $context, 'live-line.php');
        $this->waitExit($session, $context);
        $this->expectText($session, $context, 'LIVE_DONE');
        $this->expectNoText($session, $context, 'LIVE_START');
        $this->expectNoText($session, $context, 'LIVE_UPDATE');
        $this->screenshot($session, $context, $dir);
    }

    private function scenarioProgress(string $session, string $context, string $dir): void
    {
        $this->launch($session, $context, 'progress.php');
        $this->waitExit($session, $context);
        $this->expectText($session, $context, 'PROGRESS');
        $this->expectText($session, $context, '100% (4/4)');
        $this->expectNoText($session, $context, '0% (0/4)');
        $this->screenshot($session, $context, $dir);
    }

    private function scenarioSpinner(string $session, string $context, string $dir): void
    {
        $this->launch($session, $context, 'spinner.php');
        $this->waitExit($session, $context);
        $this->expectText($session, $context, 'SPINNER_DONE');
        if (!$this->cursorVisible($session, $context)) {
            throw new RuntimeException('Cursor is not visible after spinner finish.');
        }
        $this->screenshot($session, $context, $dir);
    }

    private function scenarioCursorInterrupt(string $session, string $context, string $dir): void
    {
        $this->launch($session, $context, 'cursor-interrupt.php');
        $this->waitText($session, $context, 'INTERRUPT_READY');
        if ($this->cursorVisible($session, $context)) {
            throw new RuntimeException('Cursor is still visible after CursorGuard::hide().');
        }

        $this->must($session, $context, ['key', 'press', 'Ctrl+C']);
        $this->waitExit($session, $context);
        if (!$this->cursorVisible($session, $context)) {
            throw new RuntimeException('Cursor was not restored after Ctrl+C.');
        }
        $this->screenshot($session, $context, $dir);
    }

    private function checkPipedNonTty(): void
    {
        try {
            $capabilities = $this->runFixtureProcess('capabilities.php');
            if ($capabilities['code'] !== 0) {
                throw new RuntimeException('capabilities.php exited with ' . $capabilities['code']);
            }
            foreach (['CAPABILITIES_START', 'interactive=no', 'vt100=no', 'depth=None', 'width=80', 'CAPABILITIES_END'] as $needle) {
                if (!str_contains($capabilities['stdout'], $needle)) {
                    throw new RuntimeException('Missing piped capability output: ' . $needle);
                }
            }

            $progress = $this->runFixtureProcess('progress.php');
            if ($progress['code'] !== 0) {
                throw new RuntimeException('progress.php exited with ' . $progress['code']);
            }
            foreach (['0% (0/4)', '25% (1/4)', '50% (2/4)', '75% (3/4)', '100% (4/4)'] as $needle) {
                if (!str_contains($progress['stdout'], $needle)) {
                    throw new RuntimeException('Missing piped progress output: ' . $needle);
                }
            }

            $spinner = $this->runFixtureProcess('spinner.php');
            if ($spinner['code'] !== 0) {
                throw new RuntimeException('spinner.php exited with ' . $spinner['code']);
            }
            if (!str_contains($spinner['stdout'], 'SPINNER_DONE')) {
                throw new RuntimeException('Missing piped spinner final line.');
            }
            if (str_contains($spinner['stdout'], "\033[?25")) {
                throw new RuntimeException('Piped spinner emitted cursor control codes.');
            }

            $this->passed++;
            echo "PASS piped-non-tty\n";
        } catch (Throwable $exception) {
            $this->failed++;
            echo 'FAIL piped-non-tty: ' . $exception->getMessage() . "\n";
        }
    }

    /**
     * @param callable(string, string, string): void $scenario
     */
    private function runScenario(string $name, callable $scenario): void
    {
        $session = $this->sessionPrefix . '-' . $name;
        $dir = $this->artifacts . '/' . $name;
        $context = $this->writeContext($name, $dir);
        $outcome = 'failed';

        try {
            $scenario($session, $context, $dir);
            $outcome = 'passed';
            $this->passed++;
            echo "PASS $name\n";
        } catch (Throwable $exception) {
            $this->failed++;
            echo 'FAIL ' . $name . ': ' . $exception->getMessage() . "\n";
        } finally {
            try {
                $this->command(['--session', $session, '--context-file', $context, 'trace', 'finish', $outcome]);
            } catch (Throwable) {
                // Best effort during cleanup.
            }
            try {
                $this->command(['--session', $session, 'close']);
            } catch (Throwable) {
                // Best effort during cleanup.
            }
        }
    }

    private function writeContext(string $name, string $dir): string
    {
        $this->ensureDir($dir . '/trace');
        $this->ensureDir($dir . '/failures');

        $context = [
            'operation_name' => $name,
            'artifact' => [
                'directory' => $dir . '/failures',
                'mode' => 'all',
                'include_recording' => false,
            ],
            'trace' => [
                'mode' => 'on',
                'directory' => $dir . '/trace',
            ],
        ];

        $json = json_encode($context, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $path = $dir . '/context.json';
        if (file_put_contents($path, $json . "\n") === false) {
            throw new RuntimeException('Could not write context file: ' . $path);
        }

        return $path;
    }

    /**
     * @param array<string, string> $env
     */
    private function launch(string $session, string $context, string $fixture, array $env = []): void
    {
        $args = [
            'run',
            '--restart',
            '--cols',
            '40',
            '--rows',
            '12',
            '--env',
            'COLUMNS=40',
            '--cwd',
            $this->root,
        ];

        foreach ($env as $key => $value) {
            $args[] = '--env';
            $args[] = $key . '=' . $value;
        }

        $args[] = $this->php;
        $args[] = $this->root . '/tests/fixtures/' . $fixture;

        $this->must($session, $context, $args);
    }

    private function waitExit(string $session, string $context): void
    {
        $this->must($session, $context, ['wait', 'exit', '--timeout', self::TIMEOUT_MS]);
    }

    private function waitText(string $session, string $context, string $text): void
    {
        $this->must($session, $context, ['wait', 'text', $text, '--timeout', self::TIMEOUT_MS]);
    }

    /**
     * @param list<string> $options
     */
    private function expectText(string $session, string $context, string $text, array $options = []): void
    {
        $this->must($session, $context, array_merge(
            ['expect', 'text', $text, '--timeout', self::TIMEOUT_MS],
            $options,
        ));
    }

    private function expectNoText(string $session, string $context, string $text): void
    {
        $this->must($session, $context, ['expect', 'text', $text, '--not', '--timeout', self::TIMEOUT_MS]);
    }

    private function cursorVisible(string $session, string $context): bool
    {
        $result = $this->must($session, $context, ['get', 'cursor']);
        $decoded = json_decode(trim($result['stdout']), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($decoded)
            || !isset($decoded['value'])
            || !is_array($decoded['value'])
            || !array_key_exists('visible', $decoded['value'])
            || !is_bool($decoded['value']['visible'])
        ) {
            throw new RuntimeException('Unexpected cursor payload: ' . $result['stdout']);
        }

        return $decoded['value']['visible'];
    }

    private function screenshot(string $session, string $context, string $dir): void
    {
        $path = $dir . '/screenshot.svg';
        $this->must($session, $context, ['screenshot', '-o', $path]);
        if (!is_file($path)) {
            throw new RuntimeException('Screenshot was not created: ' . $path);
        }
    }

    /**
     * @param list<string> $args
     *
     * @return array{code: int, stdout: string, stderr: string}
     */
    private function must(string $session, string $context, array $args): array
    {
        $result = $this->command(array_merge(
            ['--session', $session, '--context-file', $context],
            $args,
        ));
        if ($result['code'] !== 0) {
            $message = trim($result['stderr'] !== '' ? $result['stderr'] : $result['stdout']);

            throw new RuntimeException(sprintf(
                'tui-test %s failed (%d): %s',
                implode(' ', $args),
                $result['code'],
                $message,
            ));
        }

        return $result;
    }

    /**
     * @param list<string> $args
     *
     * @return array{code: int, stdout: string, stderr: string}
     */
    private function command(array $args): array
    {
        return $this->process(array_merge([$this->tuiTest], $args));
    }

    /**
     * @return array{code: int, stdout: string, stderr: string}
     */
    private function runFixtureProcess(string $fixture): array
    {
        return $this->process(
            [$this->php, $this->root . '/tests/fixtures/' . $fixture],
            self::cleanEnv(),
        );
    }

    /**
     * @param list<string> $command
     * @param array<string, string>|null $env
     *
     * @return array{code: int, stdout: string, stderr: string}
     */
    private function process(array $command, ?array $env = null): array
    {
        $process = proc_open(
            $command,
            [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes,
            $this->root,
            $env,
        );
        if (!is_resource($process)) {
            throw new RuntimeException('Could not start process: ' . implode(' ', $command));
        }

        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $code = proc_close($process);

        return [
            'code' => $code,
            'stdout' => $stdout === false ? '' : $stdout,
            'stderr' => $stderr === false ? '' : $stderr,
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function cleanEnv(): array
    {
        $env = getenv();

        foreach (['NO_COLOR', 'FORCE_COLOR', 'CLICO_FORCE_LEGACY_CONSOLE', 'CLICO_ASCII_ONLY', 'COLUMNS', 'TERM', 'COLORTERM'] as $key) {
            unset($env[$key]);
        }

        return $env;
    }

    private static function env(string $name): ?string
    {
        $value = getenv($name);

        return is_string($value) && $value !== '' ? $value : null;
    }

    private function ensureDir(string $dir): void
    {
        if (is_dir($dir)) {
            return;
        }
        if (!mkdir($dir, 0777, true) && !is_dir($dir)) {
            throw new RuntimeException('Could not create directory: ' . $dir);
        }
    }
}

exit((new E2eRunner())->run());
