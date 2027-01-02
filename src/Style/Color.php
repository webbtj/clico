<?php

declare(strict_types=1);

namespace Webbtj\Clico\Style;

use InvalidArgumentException;
use LogicException;

/**
 * Immutable terminal color value: named ANSI-16, 256-palette index, or RGB.
 */
final class Color
{
    /** @var array<array{int, int, int}> */
    private const ANSI16_PALETTE = [
        [0, 0, 0],
        [128, 0, 0],
        [0, 128, 0],
        [128, 128, 0],
        [0, 0, 128],
        [128, 0, 128],
        [0, 128, 128],
        [192, 192, 192],
        [128, 128, 128],
        [255, 0, 0],
        [0, 255, 0],
        [255, 255, 0],
        [0, 0, 255],
        [255, 0, 255],
        [0, 255, 255],
        [255, 255, 255],
    ];

    /** @var array{int, int, int, int, int, int} */
    private const CUBE_LEVELS = [0, 95, 135, 175, 215, 255];

    private function __construct(
        private readonly bool $named,
        private readonly ?int $index,
        private readonly ?int $red,
        private readonly ?int $green,
        private readonly ?int $blue,
    ) {
    }

    public static function black(): self
    {
        return self::named(0);
    }

    public static function red(): self
    {
        return self::named(1);
    }

    public static function green(): self
    {
        return self::named(2);
    }

    public static function yellow(): self
    {
        return self::named(3);
    }

    public static function blue(): self
    {
        return self::named(4);
    }

    public static function magenta(): self
    {
        return self::named(5);
    }

    public static function cyan(): self
    {
        return self::named(6);
    }

    public static function white(): self
    {
        return self::named(7);
    }

    public static function brightBlack(): self
    {
        return self::named(8);
    }

    public static function brightRed(): self
    {
        return self::named(9);
    }

    public static function brightGreen(): self
    {
        return self::named(10);
    }

    public static function brightYellow(): self
    {
        return self::named(11);
    }

    public static function brightBlue(): self
    {
        return self::named(12);
    }

    public static function brightMagenta(): self
    {
        return self::named(13);
    }

    public static function brightCyan(): self
    {
        return self::named(14);
    }

    public static function brightWhite(): self
    {
        return self::named(15);
    }

    /**
     * Create a 256-palette color by index.
     */
    public static function indexed(int $index): self
    {
        if ($index < 0 || $index > 255) {
            throw new InvalidArgumentException('Palette index must be between 0 and 255.');
        }

        return new self(false, $index, null, null, null);
    }

    /**
     * Create a true-color RGB value.
     */
    public static function rgb(int $red, int $green, int $blue): self
    {
        foreach ([$red, $green, $blue] as $channel) {
            if ($channel < 0 || $channel > 255) {
                throw new InvalidArgumentException('Color channels must be between 0 and 255.');
            }
        }

        return new self(false, null, $red, $green, $blue);
    }

    /**
     * Create a true-color value from a 6-digit hex string (`#RRGGBB` or `RRGGBB`).
     */
    public static function hex(string $hex): self
    {
        if (preg_match('/^#?([0-9a-fA-F]{6})$/', $hex, $matches) !== 1) {
            throw new InvalidArgumentException('Hex colors must use the format #RRGGBB or RRGGBB.');
        }

        $value = $matches[1];

        return self::rgb(
            (int) hexdec(substr($value, 0, 2)),
            (int) hexdec(substr($value, 2, 2)),
            (int) hexdec(substr($value, 4, 2)),
        );
    }

    /**
     * True when created through one of the named ANSI-16 factories.
     */
    public function isNamed(): bool
    {
        return $this->named;
    }

    /**
     * Palette index for named (0-15) and indexed (0-255) colors, or null for RGB.
     */
    public function paletteIndex(): ?int
    {
        return $this->index;
    }

    /**
     * Resolved RGB channels.
     *
     * @return array{int, int, int}
     */
    public function toRgb(): array
    {
        if ($this->red !== null && $this->green !== null && $this->blue !== null) {
            return [$this->red, $this->green, $this->blue];
        }
        if ($this->index === null) {
            throw new LogicException('Color has neither RGB channels nor a palette index.');
        }

        return self::paletteRgb($this->index);
    }

    private static function named(int $index): self
    {
        return new self(true, $index, null, null, null);
    }

    /**
     * @return array{int, int, int}
     */
    private static function paletteRgb(int $index): array
    {
        if ($index < 16) {
            return self::ANSI16_PALETTE[$index];
        }
        if ($index < 232) {
            $offset = $index - 16;
            $red = intdiv($offset, 36);
            $green = intdiv($offset % 36, 6);
            $blue = $offset % 6;

            return [
                self::CUBE_LEVELS[$red],
                self::CUBE_LEVELS[$green],
                self::CUBE_LEVELS[$blue],
            ];
        }

        $level = 8 + 10 * ($index - 232);

        return [$level, $level, $level];
    }
}
