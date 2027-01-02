<?php

declare(strict_types=1);

namespace Webbtj\Clico\Tests\Support;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Webbtj\Clico\Support\AnsiString;

final class AnsiStringTest extends TestCase
{
    public function testStripRemovesSgrSequences(): void
    {
        self::assertSame('red', AnsiString::strip("\033[31mred\033[0m"));
        self::assertSame('rgb', AnsiString::strip("\033[38;2;255;0;0mrgb\033[0m"));
        self::assertSame('plain', AnsiString::strip('plain'));
        self::assertSame('', AnsiString::strip("\033[0m"));
    }

    public function testStripRemovesOscSequences(): void
    {
        self::assertSame(
            'link',
            AnsiString::strip("\033]8;;https://example.com\033\\link\033]8;;\033\\"),
        );
        self::assertSame(
            'link',
            AnsiString::strip("\033]8;;https://example.com\007link\033]8;;\007"),
        );
    }

    public function testWidthIgnoresAnsiSequences(): void
    {
        self::assertSame(0, AnsiString::width(''));
        self::assertSame(3, AnsiString::width("\033[31mred\033[0m"));
        self::assertSame(2, AnsiString::width("\033[31m漢\033[0m"));
        self::assertSame(1, AnsiString::width("e\u{0301}"));
        self::assertSame(2, AnsiString::width('🚀'));
    }

    public function testWidthUsesLongestLine(): void
    {
        self::assertSame(5, AnsiString::width("ab\nhello"));
        self::assertSame(5, AnsiString::width("hello\n漢字"));
        self::assertSame(4, AnsiString::width("ab\n漢字"));
    }

    public function testPadAlignsToVisibleWidth(): void
    {
        self::assertSame('hi   ', AnsiString::pad('hi', 5));
        self::assertSame('   hi', AnsiString::pad('hi', 5, 'right'));
        self::assertSame(' hi  ', AnsiString::pad('hi', 5, 'center'));
        self::assertSame('漢  ', AnsiString::pad('漢', 4));
        self::assertSame("\033[31mhi\033[0m  ", AnsiString::pad("\033[31mhi\033[0m", 4));
        self::assertSame('x··', AnsiString::pad('x', 3, 'left', '·'));
    }

    public function testPadReturnsTextWhenAlreadyWideEnough(): void
    {
        self::assertSame('hello', AnsiString::pad('hello', 3));
        self::assertSame("\033[31mhello\033[0m", AnsiString::pad("\033[31mhello\033[0m", 5));
    }

    public function testPadRejectsInvalidInput(): void
    {
        $this->expectException(InvalidArgumentException::class);
        AnsiString::pad('x', 3, 'middle');
    }

    public function testPadRejectsWidePadCharacter(): void
    {
        $this->expectException(InvalidArgumentException::class);
        AnsiString::pad('x', 3, 'left', '漢');
    }

    public function testPadRejectsEscapeInPad(): void
    {
        $this->expectException(InvalidArgumentException::class);
        AnsiString::pad('x', 3, 'left', "\033[31m");
    }

    public function testPadRejectsMultilineText(): void
    {
        $this->expectException(InvalidArgumentException::class);
        AnsiString::pad("a\nb", 5);
    }

    public function testPadRejectsNegativeWidth(): void
    {
        $this->expectException(InvalidArgumentException::class);
        AnsiString::pad('x', -1);
    }

    public function testTruncateKeepsShortText(): void
    {
        self::assertSame('abc', AnsiString::truncate('abc', 3));
        self::assertSame("e\u{0301}x", AnsiString::truncate("e\u{0301}x", 2));
    }

    public function testTruncateCutsAtClosingCharacterBoundary(): void
    {
        self::assertSame('abc', AnsiString::truncate('abcdef', 3));
        self::assertSame('漢字', AnsiString::truncate('漢字漢字', 5));
        self::assertSame("e\u{0301}", AnsiString::truncate("e\u{0301}x", 1));
        self::assertSame('', AnsiString::truncate('abc', 0));
    }

    public function testTruncateAddsEllipsis(): void
    {
        self::assertSame('a…', AnsiString::truncate('abcdef', 2, '…'));
        self::assertSame('ab', AnsiString::truncate('abcdef', 2, '...'));
    }

    public function testTruncatePreservesAnsiAndResetsStyle(): void
    {
        $result = AnsiString::truncate("\033[31mhello world\033[0m", 8, '…');

        self::assertSame("\033[31mhello w\033[0m…", $result);
        self::assertSame('hello w…', AnsiString::strip($result));
        self::assertSame(8, AnsiString::width($result));
    }

    public function testTruncateReturnsUnchangedStyledTextWhenShort(): void
    {
        $text = "\033[31mhi\033[0m";

        self::assertSame($text, AnsiString::truncate($text, 5));
    }

    public function testTruncateRejectsInvalidInput(): void
    {
        $this->expectException(InvalidArgumentException::class);
        AnsiString::truncate("a\nb", 3);
    }

    public function testTruncateRejectsNegativeWidth(): void
    {
        $this->expectException(InvalidArgumentException::class);
        AnsiString::truncate('abc', -1);
    }

    public function testWrapBreaksAtSpaces(): void
    {
        self::assertSame("hello\nworld", AnsiString::wrap('hello world', 5));
        self::assertSame("a b\nc", AnsiString::wrap('a b c', 3));
        self::assertSame("one\ntwo", AnsiString::wrap('one two', 3));
        self::assertSame('hello world', AnsiString::wrap('hello world', 11));
    }

    public function testWrapHardBreaksLongWords(): void
    {
        self::assertSame("abc\ndef\ngh", AnsiString::wrap('abcdefgh', 3));
        self::assertSame("漢字\n漢字", AnsiString::wrap('漢字漢字', 4));
        self::assertSame("漢\n字\n漢\n字", AnsiString::wrap('漢字漢字', 3));
    }

    public function testWrapPreservesExistingNewlines(): void
    {
        self::assertSame("a\nb", AnsiString::wrap("a\nb", 10));
    }

    public function testWrapCarriesActiveSgrAcrossBreaks(): void
    {
        self::assertSame(
            "\033[31mhello\n\033[31mworld\033[0m",
            AnsiString::wrap("\033[31mhello world\033[0m", 5),
        );
        self::assertSame(
            "\033[31ma\n\033[31mb\033[0m",
            AnsiString::wrap("\033[31ma\nb\033[0m", 10),
        );
    }

    public function testWrapRejectsInvalidWidth(): void
    {
        $this->expectException(InvalidArgumentException::class);
        AnsiString::wrap('abc', 0);
    }
}
