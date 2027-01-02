<?php

declare(strict_types=1);

namespace Webbtj\Clico\Support;

use InvalidArgumentException;

/**
 * ANSI-aware string measurement and layout helpers.
 */
final class AnsiString
{
    /**
     * Remove ANSI escape sequences from text.
     */
    public static function strip(string $text): string
    {
        $result = '';
        foreach (self::tokenize($text) as $token) {
            if (!$token['escape']) {
                $result .= $token['text'];
            }
        }

        return $result;
    }

    /**
     * Visible display width of the longest line, ignoring ANSI escape sequences.
     */
    public static function width(string $text): int
    {
        $maximum = 0;
        $current = 0;
        foreach (self::tokenize($text) as $token) {
            if ($token['escape']) {
                continue;
            }
            if ($token['text'] === "\n") {
                $maximum = max($maximum, $current);
                $current = 0;
                continue;
            }
            $current += $token['width'];
        }

        return max($maximum, $current);
    }

    /**
     * Pad a single-line string to a visible width.
     *
     * @param string $align One of "left", "right", or "center".
     * @param string $pad A single visible character with width 1.
     */
    public static function pad(
        string $text,
        int $width,
        string $align = 'left',
        string $pad = ' ',
    ): string {
        if ($width < 0) {
            throw new InvalidArgumentException('The pad width must be 0 or more.');
        }
        if (!in_array($align, ['left', 'right', 'center'], true)) {
            throw new InvalidArgumentException('The align value must be "left", "right", or "center".');
        }
        if (str_contains($text, "\n")) {
            throw new InvalidArgumentException('Padding a multi-line string is not supported.');
        }
        if (self::strip($pad) !== $pad || self::width($pad) !== 1) {
            throw new InvalidArgumentException('The pad string must be one visible character with width 1.');
        }

        $visible = self::width($text);
        if ($visible >= $width) {
            return $text;
        }

        $gap = $width - $visible;
        $left = match ($align) {
            'right' => $gap,
            'center' => intdiv($gap, 2),
            default => 0,
        };
        $right = $gap - $left;

        return str_repeat($pad, $left) . $text . str_repeat($pad, $right);
    }

    /**
     * Cut a single-line string to a visible width, optionally adding an ellipsis.
     */
    public static function truncate(string $text, int $width, string $ellipsis = ''): string
    {
        if ($width < 0) {
            throw new InvalidArgumentException('The maximum width must be 0 or more.');
        }
        if (str_contains($text, "\n")) {
            throw new InvalidArgumentException('Truncating a multi-line string is not supported.');
        }

        $tokens = self::tokenize($text);
        $visible = 0;
        foreach ($tokens as $token) {
            if (!$token['escape']) {
                $visible += $token['width'];
            }
        }
        if ($visible <= $width) {
            return $text;
        }

        $ellipsisWidth = self::width(self::strip($ellipsis));
        if ($ellipsisWidth > $width) {
            $ellipsis = '';
            $ellipsisWidth = 0;
        }

        $budget = $width - $ellipsisWidth;
        $result = '';
        $used = 0;
        $hasSgr = false;
        foreach ($tokens as $token) {
            if ($token['escape']) {
                if (self::isSgr($token['text'])) {
                    $hasSgr = true;
                }
                $result .= $token['text'];
                continue;
            }
            if ($used + $token['width'] > $budget) {
                break;
            }
            $used += $token['width'];
            $result .= $token['text'];
        }

        if ($hasSgr && !str_ends_with($result, "\033[0m")) {
            $result .= "\033[0m";
        }

        return $result . $ellipsis;
    }

    /**
     * Wrap text to a visible width, breaking at spaces and hard-breaking long words.
     *
     * Existing newlines are preserved, and active SGR styles carry across
     * inserted line breaks.
     */
    public static function wrap(string $text, int $width): string
    {
        if ($width < 1) {
            throw new InvalidArgumentException('The wrap width must be at least 1.');
        }

        $tokens = self::tokenize($text);
        $output = '';
        $lineWidth = 0;
        $lineHasContent = false;
        /** @var list<int> $word */
        $word = [];
        $wordWidth = 0;
        /** @var list<int> $separator */
        $separator = [];
        $separatorWidth = 0;

        foreach ($tokens as $index => $token) {
            if ($token['escape']) {
                $word[] = $index;
                continue;
            }
            if ($token['text'] === "\n") {
                self::flushWord(
                    $tokens,
                    $width,
                    $word,
                    $wordWidth,
                    $separator,
                    $separatorWidth,
                    $output,
                    $lineWidth,
                    $lineHasContent,
                );
                $separator = [];
                $separatorWidth = 0;
                $output .= "\n" . $token['active'];
                $lineWidth = 0;
                $lineHasContent = false;
                continue;
            }
            if ($token['text'] === ' ') {
                self::flushWord(
                    $tokens,
                    $width,
                    $word,
                    $wordWidth,
                    $separator,
                    $separatorWidth,
                    $output,
                    $lineWidth,
                    $lineHasContent,
                );
                $separator[] = $index;
                $separatorWidth += $token['width'];
                continue;
            }
            $word[] = $index;
            $wordWidth += $token['width'];
        }

        self::flushWord(
            $tokens,
            $width,
            $word,
            $wordWidth,
            $separator,
            $separatorWidth,
            $output,
            $lineWidth,
            $lineHasContent,
        );
        foreach ($separator as $index) {
            $separatorToken = $tokens[$index];
            if ($lineWidth + $separatorToken['width'] > $width) {
                break;
            }
            $output .= $separatorToken['text'];
            $lineWidth += $separatorToken['width'];
        }

        return $output;
    }

    /**
     * @param list<array{escape: bool, text: string, width: int, active: string}> $tokens
     * @param list<int> $word
     * @param list<int> $separator
     */
    private static function flushWord(
        array $tokens,
        int $width,
        array &$word,
        int &$wordWidth,
        array &$separator,
        int &$separatorWidth,
        string &$output,
        int &$lineWidth,
        bool &$lineHasContent,
    ): void {
        if ($word === []) {
            return;
        }

        if ($wordWidth === 0) {
            foreach ($word as $index) {
                $output .= $tokens[$index]['text'];
            }
            $word = [];
            $separator = [];
            $separatorWidth = 0;

            return;
        }

        if ($lineHasContent && $lineWidth + $separatorWidth + $wordWidth <= $width) {
            foreach ($separator as $index) {
                $output .= $tokens[$index]['text'];
            }
            foreach ($word as $index) {
                $output .= $tokens[$index]['text'];
            }
            $lineWidth += $separatorWidth + $wordWidth;
        } elseif (!$lineHasContent && $wordWidth <= $width) {
            foreach ($word as $index) {
                $output .= $tokens[$index]['text'];
            }
            $lineWidth = $wordWidth;
            $lineHasContent = true;
        } else {
            if ($lineHasContent) {
                $output .= "\n" . $tokens[$word[0]]['active'];
                $lineWidth = 0;
                $lineHasContent = false;
            }
            if ($wordWidth <= $width) {
                foreach ($word as $index) {
                    $output .= $tokens[$index]['text'];
                }
                $lineWidth = $wordWidth;
                $lineHasContent = true;
            } else {
                foreach ($word as $index) {
                    $token = $tokens[$index];
                    if (!$token['escape']
                        && $token['width'] > 0
                        && $lineWidth > 0
                        && $lineWidth + $token['width'] > $width
                    ) {
                        $output .= "\n" . $token['active'];
                        $lineWidth = 0;
                    }
                    $output .= $token['text'];
                    if (!$token['escape']) {
                        $lineWidth += $token['width'];
                        if ($token['width'] > 0) {
                            $lineHasContent = true;
                        }
                    }
                }
            }
        }

        $word = [];
        $wordWidth = 0;
        $separator = [];
        $separatorWidth = 0;
    }

    /**
     * Split text into ANSI escape and visible cluster tokens.
     *
     * @return list<array{escape: bool, text: string, width: int, active: string}>
     */
    private static function tokenize(string $text): array
    {
        $tokens = [];
        $active = '';
        $length = strlen($text);
        $offset = 0;

        while ($offset < $length) {
            if ($text[$offset] === "\033") {
                $end = self::escapeEnd($text, $offset);
                $escape = substr($text, $offset, $end - $offset);
                $tokens[] = [
                    'escape' => true,
                    'text' => $escape,
                    'width' => 0,
                    'active' => $active,
                ];
                if (self::isSgr($escape)) {
                    $active = self::isSgrReset($escape) ? '' : $active . $escape;
                }
                $offset = $end;
                continue;
            }

            [$cluster, $size, $width] = self::readCluster($text, $offset);
            $tokens[] = [
                'escape' => false,
                'text' => $cluster,
                'width' => $width,
                'active' => $active,
            ];
            $offset += $size;
        }

        return $tokens;
    }

    /**
     * Read one visible cluster: a base character with attached zero-width
     * marks and ZWJ-joined characters.
     *
     * @return array{string, int, int} Cluster text, byte size, and display width.
     */
    private static function readCluster(string $text, int $offset): array
    {
        $length = strlen($text);
        $start = $offset;
        [$codepoint, $size] = UnicodeWidth::decodeAt($text, $offset);
        $cluster = substr($text, $offset, $size);
        $offset += $size;
        $width = UnicodeWidth::charWidth($codepoint);

        while ($offset < $length) {
            [$next, $nextSize] = UnicodeWidth::decodeAt($text, $offset);
            if ($next === 0x200D) {
                $cluster .= substr($text, $offset, $nextSize);
                $offset += $nextSize;
                while ($offset < $length) {
                    [$following, $followingSize] = UnicodeWidth::decodeAt($text, $offset);
                    if ($following === 0x200D) {
                        break;
                    }
                    if (self::isExtend($following)) {
                        $cluster .= substr($text, $offset, $followingSize);
                        $offset += $followingSize;
                        continue;
                    }
                    $cluster .= substr($text, $offset, $followingSize);
                    $offset += $followingSize;
                    break;
                }
                continue;
            }
            if (self::isExtend($next)) {
                $cluster .= substr($text, $offset, $nextSize);
                $offset += $nextSize;
                continue;
            }
            break;
        }

        return [$cluster, $offset - $start, $width];
    }

    /**
     * Find the exclusive end offset of the escape sequence starting at $offset.
     */
    private static function escapeEnd(string $text, int $offset): int
    {
        $length = strlen($text);
        $next = $offset + 1;
        if ($next >= $length) {
            return $length;
        }

        $marker = $text[$next];
        if ($marker === '[') {
            $index = $next + 1;
            while ($index < $length) {
                $byte = ord($text[$index]);
                if ($byte >= 0x40 && $byte <= 0x7E) {
                    return $index + 1;
                }
                if ($byte < 0x20 || $byte > 0x3F) {
                    return $index;
                }
                $index++;
            }

            return $length;
        }
        if ($marker === ']' || $marker === 'P' || $marker === '_' || $marker === '^' || $marker === 'X') {
            $index = $next + 1;
            while ($index < $length) {
                if ($text[$index] === "\007") {
                    return $index + 1;
                }
                if ($text[$index] === "\033" && ($text[$index + 1] ?? '') === '\\') {
                    return $index + 2;
                }
                $index++;
            }

            return $length;
        }

        return $next + 1;
    }

    private static function isExtend(int $codepoint): bool
    {
        return $codepoint >= 0x20
            && $codepoint !== 0x7F
            && UnicodeWidth::charWidth($codepoint) === 0;
    }

    private static function isSgr(string $escape): bool
    {
        return strlen($escape) >= 3
            && str_starts_with($escape, "\033[")
            && str_ends_with($escape, 'm');
    }

    private static function isSgrReset(string $escape): bool
    {
        $parameters = substr($escape, 2, -1);

        return $parameters === '' || preg_match('/^[0;]*$/', $parameters) === 1;
    }
}
