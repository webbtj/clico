<?php

declare(strict_types=1);

namespace Webbtj\Clico\Support;

/**
 * Destination for stream output. Auto routes interactive output to STDERR when STDOUT is piped.
 */
enum OutputTarget
{
    case Auto;
    case Stdout;
    case Stderr;
}
