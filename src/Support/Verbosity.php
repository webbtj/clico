<?php

declare(strict_types=1);

namespace Webbtj\Clico\Support;

/**
 * Ordered verbosity tier; higher values produce more diagnostic output.
 */
enum Verbosity: int
{
    case Silent = -2;
    case Quiet = -1;
    case Normal = 0;
    case Verbose = 1;
    case VeryVerbose = 2;
    case Debug = 3;
}
