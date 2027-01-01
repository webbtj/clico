<?php

declare(strict_types=1);

namespace Webbtj\Clico\Support;

/**
 * Ordered color capability tier; higher values support richer escape output.
 */
enum ColorDepth: int
{
    case None = 0;
    case Ansi16 = 1;
    case Ansi256 = 2;
    case TrueColor = 3;
}
