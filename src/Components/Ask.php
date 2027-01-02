<?php

declare(strict_types=1);

namespace Webbtj\Clico\Components;

use InvalidArgumentException;
use Webbtj\Clico\Contracts\InputInterface;
use Webbtj\Clico\Contracts\OutputInterface;

/**
 * Line-based prompt that reads through InputInterface.
 */
final class Ask
{
    public function __construct(
        private readonly OutputInterface $output,
        private readonly InputInterface $input,
    ) {
    }

    /**
     * Write the question and return the answer.
     *
     * With choices, a valid 1-based choice number returns its 0-based index.
     * With allowCustom, any other input returns the entered string.
     *
     * @param array<array-key, string> $choices
     *
     * @return string|int|null The answer, or null at EOF.
     */
    public function ask(string $question, array $choices = [], bool $allowCustom = false): string|int|null
    {
        $options = $this->normalizeChoices($choices);

        if ($options === []) {
            $this->output->write($question . ': ');

            return $this->input->readLine();
        }

        $this->output->write($question . ":\n");
        foreach ($options as $index => $choice) {
            $this->output->writeln(sprintf('  %d) %s', $index + 1, $choice));
        }
        $this->output->write($allowCustom ? 'Choice or text: ' : 'Choice: ');

        $line = $this->input->readLine();
        if ($line === null) {
            return null;
        }

        $trimmed = trim($line);
        if (preg_match('/^[0-9]+$/', $trimmed) === 1) {
            $number = (int) $trimmed;
            if ($number >= 1 && $number <= count($options)) {
                return $number - 1;
            }
        }

        if ($allowCustom) {
            return $line;
        }

        throw new InvalidArgumentException(sprintf(
            'Choice must be a number between 1 and %d.',
            count($options),
        ));
    }

    /**
     * @param array<array-key, mixed> $choices
     *
     * @return list<string>
     */
    private function normalizeChoices(array $choices): array
    {
        $normalized = [];
        foreach ($choices as $choice) {
            if (!is_string($choice)) {
                throw new InvalidArgumentException('Ask choices must be strings.');
            }
            $normalized[] = $choice;
        }

        return $normalized;
    }
}
