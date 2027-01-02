<?php

declare(strict_types=1);

namespace Webbtj\Clico\Style;

use Webbtj\Clico\Support\ColorDepth;

/**
 * Emits SGR escape codes for a Style, downgrading colors to fit a ColorDepth.
 */
final class AnsiRenderer
{
    /** @var array{int, int, int, int, int, int} */
    private const CUBE_LEVELS = [0, 95, 135, 175, 215, 255];

    /**
     * SGR start sequence for a style at the given depth, or an empty string.
     */
    public static function start(Style $style, ColorDepth $depth): string
    {
        $parameters = self::sgrParameters($style, $depth);
        if ($parameters === []) {
            return '';
        }

        return "\033[" . implode(';', $parameters) . 'm';
    }

    /**
     * SGR reset sequence for the given depth, or an empty string.
     */
    public static function reset(ColorDepth $depth): string
    {
        return $depth === ColorDepth::None ? '' : "\033[0m";
    }

    /**
     * Render styled text. Returns the text unchanged when there are no codes.
     */
    public static function render(string $text, Style $style, ColorDepth $depth): string
    {
        $start = self::start($style, $depth);
        if ($start === '') {
            return $text;
        }

        return $start . $text . self::reset($depth);
    }

    /**
     * SGR parameter values for a style at the given depth.
     *
     * @return list<string>
     */
    public static function sgrParameters(Style $style, ColorDepth $depth): array
    {
        if ($depth === ColorDepth::None) {
            return [];
        }

        $parameters = [];
        if ($style->isBold()) {
            $parameters[] = '1';
        }
        if ($style->isDim()) {
            $parameters[] = '2';
        }
        if ($style->isItalic()) {
            $parameters[] = '3';
        }
        if ($style->isUnderline()) {
            $parameters[] = '4';
        }
        if ($style->isBlink()) {
            $parameters[] = '5';
        }
        if ($style->isInverse()) {
            $parameters[] = '7';
        }
        if ($style->isHidden()) {
            $parameters[] = '8';
        }
        if ($style->isStrikethrough()) {
            $parameters[] = '9';
        }

        $foreground = $style->foreground();
        if ($foreground !== null) {
            $parameters[] = self::colorCode($foreground, false, $depth);
        }
        $background = $style->background();
        if ($background !== null) {
            $parameters[] = self::colorCode($background, true, $depth);
        }

        return $parameters;
    }

    private static function colorCode(Color $color, bool $background, ColorDepth $depth): string
    {
        $index = $color->paletteIndex();
        if ($color->isNamed() && $index !== null) {
            return self::ansi16Code($index, $background);
        }
        if ($index !== null) {
            if ($depth === ColorDepth::Ansi16) {
                if ($index < 16) {
                    return self::ansi16Code($index, $background);
                }
                [$red, $green, $blue] = $color->toRgb();

                return self::ansi16Code(self::nearestAnsi16($red, $green, $blue), $background);
            }

            return ($background ? '48' : '38') . ';5;' . $index;
        }

        [$red, $green, $blue] = $color->toRgb();
        if ($depth === ColorDepth::TrueColor) {
            return ($background ? '48' : '38') . ";2;$red;$green;$blue";
        }
        if ($depth === ColorDepth::Ansi256) {
            $nearest = self::nearest256($red, $green, $blue);

            return ($background ? '48' : '38') . ';5;' . $nearest;
        }

        return self::ansi16Code(self::nearestAnsi16($red, $green, $blue), $background);
    }

    private static function ansi16Code(int $index, bool $background): string
    {
        $base = $background ? ($index < 8 ? 40 : 100) : ($index < 8 ? 30 : 90);

        return (string) ($base + ($index % 8));
    }

    private static function nearestAnsi16(int $red, int $green, int $blue): int
    {
        $bestIndex = 0;
        $bestDistance = PHP_INT_MAX;
        for ($index = 0; $index < 16; $index++) {
            [$paletteRed, $paletteGreen, $paletteBlue] = Color::indexed($index)->toRgb();
            $distance = self::distanceSquared($red, $green, $blue, $paletteRed, $paletteGreen, $paletteBlue);
            if ($distance < $bestDistance) {
                $bestDistance = $distance;
                $bestIndex = $index;
            }
        }

        return $bestIndex;
    }

    private static function nearest256(int $red, int $green, int $blue): int
    {
        $redLevel = self::nearestCubeLevel($red);
        $greenLevel = self::nearestCubeLevel($green);
        $blueLevel = self::nearestCubeLevel($blue);
        $cubeIndex = 16 + 36 * $redLevel + 6 * $greenLevel + $blueLevel;
        $cubeDistance = self::distanceSquared(
            $red,
            $green,
            $blue,
            self::CUBE_LEVELS[$redLevel],
            self::CUBE_LEVELS[$greenLevel],
            self::CUBE_LEVELS[$blueLevel],
        );

        $average = intdiv($red + $green + $blue, 3);
        $grayStep = max(0, min(23, (int) round(($average - 8) / 10)));
        $grayValue = 8 + 10 * $grayStep;
        $grayDistance = self::distanceSquared($red, $green, $blue, $grayValue, $grayValue, $grayValue);

        return $grayDistance < $cubeDistance ? 232 + $grayStep : $cubeIndex;
    }

    private static function nearestCubeLevel(int $value): int
    {
        $bestLevel = 0;
        $bestDistance = PHP_INT_MAX;
        foreach (self::CUBE_LEVELS as $level => $cubeValue) {
            $distance = abs($value - $cubeValue);
            if ($distance < $bestDistance) {
                $bestDistance = $distance;
                $bestLevel = $level;
            }
        }

        return $bestLevel;
    }

    private static function distanceSquared(
        int $red,
        int $green,
        int $blue,
        int $otherRed,
        int $otherGreen,
        int $otherBlue,
    ): int {
        $redDelta = $red - $otherRed;
        $greenDelta = $green - $otherGreen;
        $blueDelta = $blue - $otherBlue;

        return $redDelta * $redDelta + $greenDelta * $greenDelta + $blueDelta * $blueDelta;
    }
}
