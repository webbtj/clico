<?php

declare(strict_types=1);

namespace Webbtj\Clico\Tests\Style;

use PHPUnit\Framework\TestCase;
use Webbtj\Clico\Style\Color;
use Webbtj\Clico\Style\Style;

final class StyleTest extends TestCase
{
    public function testDefaultsAreEmpty(): void
    {
        $style = new Style();

        self::assertNull($style->foreground());
        self::assertNull($style->background());
        self::assertFalse($style->isBold());
        self::assertFalse($style->isDim());
        self::assertFalse($style->isItalic());
        self::assertFalse($style->isUnderline());
        self::assertFalse($style->isBlink());
        self::assertFalse($style->isInverse());
        self::assertFalse($style->isHidden());
        self::assertFalse($style->isStrikethrough());
    }

    public function testConstructorAcceptsColorsAndModifiers(): void
    {
        $style = new Style(
            foreground: Color::red(),
            background: Color::blue(),
            bold: true,
            underline: true,
        );

        self::assertEquals(Color::red(), $style->foreground());
        self::assertEquals(Color::blue(), $style->background());
        self::assertTrue($style->isBold());
        self::assertTrue($style->isUnderline());
        self::assertFalse($style->isItalic());
    }

    public function testFgAndBgReturnNewInstances(): void
    {
        $base = new Style();
        $withForeground = $base->fg(Color::green());
        $withBackground = $withForeground->bg(Color::yellow());

        self::assertNull($base->foreground());
        self::assertEquals(Color::green(), $withForeground->foreground());
        self::assertNull($withForeground->background());
        self::assertEquals(Color::green(), $withBackground->foreground());
        self::assertEquals(Color::yellow(), $withBackground->background());
    }

    public function testModifierMethodsToggleAndKeepOtherFields(): void
    {
        $base = new Style(foreground: Color::cyan());

        self::assertTrue($base->bold()->isBold());
        self::assertTrue($base->dim()->isDim());
        self::assertTrue($base->italic()->isItalic());
        self::assertTrue($base->underline()->isUnderline());
        self::assertTrue($base->blink()->isBlink());
        self::assertTrue($base->inverse()->isInverse());
        self::assertTrue($base->hidden()->isHidden());
        self::assertTrue($base->strikethrough()->isStrikethrough());

        $bold = $base->bold();
        self::assertFalse($bold->bold(false)->isBold());
        self::assertEquals(Color::cyan(), $bold->foreground());
        self::assertFalse($base->isBold());
    }

    public function testChainedModifiersStayIndependent(): void
    {
        $a = (new Style())->bold();
        $b = $a->italic();

        self::assertTrue($a->isBold());
        self::assertFalse($a->isItalic());
        self::assertTrue($b->isBold());
        self::assertTrue($b->isItalic());
    }
}
