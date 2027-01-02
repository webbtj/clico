<?php

declare(strict_types=1);

namespace Webbtj\Clico\Style;

/**
 * Immutable text style definition: foreground, background, and modifiers.
 */
final class Style
{
    public function __construct(
        private readonly ?Color $foreground = null,
        private readonly ?Color $background = null,
        private readonly bool $bold = false,
        private readonly bool $dim = false,
        private readonly bool $italic = false,
        private readonly bool $underline = false,
        private readonly bool $blink = false,
        private readonly bool $inverse = false,
        private readonly bool $hidden = false,
        private readonly bool $strikethrough = false,
    ) {
    }

    public function fg(Color $color): self
    {
        return new self(
            $color,
            $this->background,
            $this->bold,
            $this->dim,
            $this->italic,
            $this->underline,
            $this->blink,
            $this->inverse,
            $this->hidden,
            $this->strikethrough,
        );
    }

    public function bg(Color $color): self
    {
        return new self(
            $this->foreground,
            $color,
            $this->bold,
            $this->dim,
            $this->italic,
            $this->underline,
            $this->blink,
            $this->inverse,
            $this->hidden,
            $this->strikethrough,
        );
    }

    public function bold(bool $enabled = true): self
    {
        return new self(
            $this->foreground,
            $this->background,
            $enabled,
            $this->dim,
            $this->italic,
            $this->underline,
            $this->blink,
            $this->inverse,
            $this->hidden,
            $this->strikethrough,
        );
    }

    public function dim(bool $enabled = true): self
    {
        return new self(
            $this->foreground,
            $this->background,
            $this->bold,
            $enabled,
            $this->italic,
            $this->underline,
            $this->blink,
            $this->inverse,
            $this->hidden,
            $this->strikethrough,
        );
    }

    public function italic(bool $enabled = true): self
    {
        return new self(
            $this->foreground,
            $this->background,
            $this->bold,
            $this->dim,
            $enabled,
            $this->underline,
            $this->blink,
            $this->inverse,
            $this->hidden,
            $this->strikethrough,
        );
    }

    public function underline(bool $enabled = true): self
    {
        return new self(
            $this->foreground,
            $this->background,
            $this->bold,
            $this->dim,
            $this->italic,
            $enabled,
            $this->blink,
            $this->inverse,
            $this->hidden,
            $this->strikethrough,
        );
    }

    public function blink(bool $enabled = true): self
    {
        return new self(
            $this->foreground,
            $this->background,
            $this->bold,
            $this->dim,
            $this->italic,
            $this->underline,
            $enabled,
            $this->inverse,
            $this->hidden,
            $this->strikethrough,
        );
    }

    public function inverse(bool $enabled = true): self
    {
        return new self(
            $this->foreground,
            $this->background,
            $this->bold,
            $this->dim,
            $this->italic,
            $this->underline,
            $this->blink,
            $enabled,
            $this->hidden,
            $this->strikethrough,
        );
    }

    public function hidden(bool $enabled = true): self
    {
        return new self(
            $this->foreground,
            $this->background,
            $this->bold,
            $this->dim,
            $this->italic,
            $this->underline,
            $this->blink,
            $this->inverse,
            $enabled,
            $this->strikethrough,
        );
    }

    public function strikethrough(bool $enabled = true): self
    {
        return new self(
            $this->foreground,
            $this->background,
            $this->bold,
            $this->dim,
            $this->italic,
            $this->underline,
            $this->blink,
            $this->inverse,
            $this->hidden,
            $enabled,
        );
    }

    public function foreground(): ?Color
    {
        return $this->foreground;
    }

    public function background(): ?Color
    {
        return $this->background;
    }

    public function isBold(): bool
    {
        return $this->bold;
    }

    public function isDim(): bool
    {
        return $this->dim;
    }

    public function isItalic(): bool
    {
        return $this->italic;
    }

    public function isUnderline(): bool
    {
        return $this->underline;
    }

    public function isBlink(): bool
    {
        return $this->blink;
    }

    public function isInverse(): bool
    {
        return $this->inverse;
    }

    public function isHidden(): bool
    {
        return $this->hidden;
    }

    public function isStrikethrough(): bool
    {
        return $this->strikethrough;
    }
}
