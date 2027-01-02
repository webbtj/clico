<?php

declare(strict_types=1);

namespace Webbtj\Clico\Tests\Support;

use PHPUnit\Framework\TestCase;
use Webbtj\Clico\Support\UnicodeWidth;

final class UnicodeWidthTest extends TestCase
{
    public function testEmptyStringHasZeroWidth(): void
    {
        self::assertSame(0, UnicodeWidth::width(''));
    }

    public function testAsciiFastPathUsesByteLength(): void
    {
        self::assertSame(5, UnicodeWidth::width('hello'));
        self::assertSame(3, UnicodeWidth::width("a\tb"));
    }

    public function testNarrowUnicodeCharactersHaveWidthOne(): void
    {
        self::assertSame(1, UnicodeWidth::width('é'));
        self::assertSame(1, UnicodeWidth::width('ｱ'));
        self::assertSame(4, UnicodeWidth::width('café'));
    }

    public function testCombiningMarksAreZeroWidth(): void
    {
        self::assertSame(1, UnicodeWidth::width("e\u{0301}"));
        self::assertSame(1, UnicodeWidth::width("e\u{FE0F}"));
        self::assertSame(2, UnicodeWidth::width("a\u{200B}b"));
    }

    public function testEastAsianWideCharactersHaveWidthTwo(): void
    {
        self::assertSame(4, UnicodeWidth::width('漢字'));
        self::assertSame(2, UnicodeWidth::width('Ａ'));
        self::assertSame(2, UnicodeWidth::width('🚀'));
        self::assertSame(2, UnicodeWidth::width('👍🏽'));
    }

    public function testZwjSequencesCountAsOneClusterWidth(): void
    {
        self::assertSame(2, UnicodeWidth::width("👨\u{200D}👩\u{200D}👧\u{200D}👦"));
        self::assertSame(2, UnicodeWidth::width("👩\u{200D}💻"));
    }

    public function testInvalidUtf8DecodesAsReplacementWidthOne(): void
    {
        self::assertSame(1, UnicodeWidth::width("\xFF"));
        self::assertSame(2, UnicodeWidth::width("a\xFF"));
    }

    public function testCharWidthForCodePoints(): void
    {
        self::assertSame(1, UnicodeWidth::charWidth(0x41));
        self::assertSame(0, UnicodeWidth::charWidth(0x0301));
        self::assertSame(2, UnicodeWidth::charWidth(0x6F22));
        self::assertSame(0, UnicodeWidth::charWidth(0x200D));
        self::assertSame(0, UnicodeWidth::charWidth(0x0A));
        self::assertSame(2, UnicodeWidth::charWidth(0x1F680));
    }

    public function testCodepointsDecodesUtf8(): void
    {
        self::assertSame(
            [0x61, 0xE9, 0x6F22],
            iterator_to_array(UnicodeWidth::codepoints("aé漢")),
        );
    }

    public function testDecodeAtRejectsInvalidSequences(): void
    {
        self::assertSame([0xFFFD, 1], UnicodeWidth::decodeAt("\xE0\x80\x80", 0));
        self::assertSame([0xFFFD, 1], UnicodeWidth::decodeAt("\xED\xA0\x80", 0));
        self::assertSame([0xFFFD, 1], UnicodeWidth::decodeAt("\xE6\xBC", 0));
        self::assertSame([0xFFFD, 1], UnicodeWidth::decodeAt('', 0));
    }
}
