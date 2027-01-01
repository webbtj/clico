<?php

declare(strict_types=1);

namespace Webbtj\Clico\Contracts;

use Webbtj\Clico\Support\Capabilities;

/**
 * A value that renders to a string for the current terminal capabilities.
 */
interface Renderable
{
    public function render(Capabilities $caps): string;
}
