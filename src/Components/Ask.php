<?php

declare(strict_types=1);

namespace Webbtj\Clico\Components;

use Webbtj\Clico\Contracts\InputInterface;
use Webbtj\Clico\Contracts\OutputInterface;

/**
 * Line-based text prompt that reads through InputInterface.
 */
final class Ask
{
    public function __construct(
        private readonly OutputInterface $output,
        private readonly InputInterface $input,
    ) {
    }

    /**
     * Write the question and return the next input line, or null at EOF.
     */
    public function ask(string $question): ?string
    {
        $this->output->write($question . ': ');

        return $this->input->readLine();
    }
}
