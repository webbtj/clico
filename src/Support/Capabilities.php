<?php

declare(strict_types=1);

namespace Webbtj\Clico\Support;

use InvalidArgumentException;

/**
 * Detected terminal capabilities for one output stream.
 */
final class Capabilities
{
    public const DEFAULT_WIDTH = 80;

    public function __construct(
        private readonly bool $interactive,
        private readonly ColorDepth $colorDepth,
        private readonly bool $vt100,
        private readonly bool $unicode,
        private readonly int $width,
        private readonly bool $legacyConsole = false,
    ) {
        if ($width < 1) {
            throw new InvalidArgumentException('Terminal width must be at least 1.');
        }
        if ($legacyConsole && $vt100) {
            throw new InvalidArgumentException('A legacy console cannot support VT100.');
        }
    }

    /**
     * Detect capabilities from a stream and environment.
     *
     * @param array<string, string>|null $env Environment overrides; null reads the process environment.
     * @param bool|null $isTty Override TTY detection for deterministic tests.
     * @param int|null $width Override terminal width for deterministic tests.
     * @param bool|null $vt100 Override host VT100 detection for deterministic tests.
     */
    public static function detect(
        mixed $stream = null,
        ?array $env = null,
        ?bool $isTty = null,
        ?int $width = null,
        ?bool $vt100 = null,
    ): self {
        if ($stream !== null && !is_resource($stream)) {
            throw new InvalidArgumentException('The stream must be a stream resource or null.');
        }

        if ($stream === null && defined('STDOUT')) {
            $stdout = constant('STDOUT');
            if (is_resource($stdout)) {
                $stream = $stdout;
            }
        }

        $environment = $env ?? self::processEnvironment();
        $interactive = $isTty ?? (is_resource($stream) && stream_isatty($stream));

        $term = strtolower($environment['TERM'] ?? '');
        $dumbTerminal = $term === 'dumb';
        $legacyOverride = self::envFlag($environment, 'CLICO_FORCE_LEGACY_CONSOLE');
        $asciiOnly = self::envFlag($environment, 'CLICO_ASCII_ONLY');

        $hostVt100 = $vt100 ?? self::detectHostVt100($interactive, $stream);
        $legacyConsole = $legacyOverride || ($interactive && !$hostVt100);
        $supportsVt100 = $interactive && $hostVt100 && !$legacyConsole && !$dumbTerminal;

        return new self(
            $interactive,
            self::detectColorDepth($environment, $interactive, $dumbTerminal, $legacyConsole),
            $supportsVt100,
            !$asciiOnly && !$dumbTerminal && !$legacyConsole,
            $width ?? self::resolveWidth($environment),
            $legacyConsole,
        );
    }

    public function isInteractive(): bool
    {
        return $this->interactive;
    }

    public function colorDepth(): ColorDepth
    {
        return $this->colorDepth;
    }

    public function supportsVt100(): bool
    {
        return $this->vt100;
    }

    public function supportsUnicode(): bool
    {
        return $this->unicode;
    }

    public function width(): int
    {
        return $this->width;
    }

    public function isLegacyConsole(): bool
    {
        return $this->legacyConsole;
    }

    /**
     * @return array<string, string>
     */
    private static function processEnvironment(): array
    {
        return getenv() ?: [];
    }

    /**
     * @param array<string, string> $env
     */
    private static function detectColorDepth(
        array $env,
        bool $interactive,
        bool $dumbTerminal,
        bool $legacyConsole,
    ): ColorDepth {
        if (isset($env['NO_COLOR']) && $env['NO_COLOR'] !== '') {
            return ColorDepth::None;
        }

        $forced = self::forcedColorDepth($env['FORCE_COLOR'] ?? null);
        if ($forced !== null) {
            return $forced;
        }

        if (!$interactive || $dumbTerminal || $legacyConsole) {
            return ColorDepth::None;
        }

        return self::terminalColorDepth($env);
    }

    private static function forcedColorDepth(?string $value): ?ColorDepth
    {
        return match ($value) {
            '0' => ColorDepth::None,
            '1' => ColorDepth::Ansi16,
            '2' => ColorDepth::Ansi256,
            '3' => ColorDepth::TrueColor,
            default => null,
        };
    }

    /**
     * @param array<string, string> $env
     */
    private static function terminalColorDepth(array $env): ColorDepth
    {
        $colorTerm = strtolower($env['COLORTERM'] ?? '');
        $term = strtolower($env['TERM'] ?? '');

        if ($colorTerm === 'truecolor'
            || $colorTerm === '24bit'
            || str_contains($term, 'truecolor')
            || str_contains($term, '24bit')
        ) {
            return ColorDepth::TrueColor;
        }

        if ($colorTerm === '256color' || $colorTerm === '256' || str_contains($term, '256color')) {
            return ColorDepth::Ansi256;
        }

        return ColorDepth::Ansi16;
    }

    /**
     * @param array<string, string> $env
     */
    private static function resolveWidth(array $env): int
    {
        $columns = $env['COLUMNS'] ?? null;
        if ($columns !== null && preg_match('/^[0-9]+$/', $columns) === 1) {
            $width = (int) $columns;
            if ($width > 0) {
                return $width;
            }
        }

        return self::DEFAULT_WIDTH;
    }

    private static function detectHostVt100(bool $interactive, mixed $stream): bool
    {
        if (!$interactive) {
            return false;
        }
        if (!function_exists('sapi_windows_vt100_support')) {
            return true;
        }
        if (!is_resource($stream)) {
            return false;
        }

        return sapi_windows_vt100_support($stream);
    }

    /**
     * @param array<string, string> $env
     */
    private static function envFlag(array $env, string $key): bool
    {
        $value = strtolower($env[$key] ?? '');

        return in_array($value, ['1', 'true', 'yes', 'on'], true);
    }
}
