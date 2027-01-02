<?php

declare(strict_types=1);

namespace Webbtj\Clico\Components;

use InvalidArgumentException;
use Webbtj\Clico\Contracts\InputInterface;
use Webbtj\Clico\Contracts\OutputInterface;
use Webbtj\Clico\Support\StreamInput;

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
     * @return string|int|null The answer, the default at EOF/timeout, or null.
     */
    public function ask(
        string $question,
        array $choices = [],
        bool $allowCustom = false,
        string|int|null $default = null,
        ?float $timeoutSeconds = null,
    ): string|int|null {
        $options = $this->normalizeChoices($choices);
        $this->validateDefault($default, $options, $allowCustom);
        $this->validateTimeout($timeoutSeconds);

        if ($options === []) {
            return $this->askText($question, $default, $timeoutSeconds);
        }

        return $this->askChoices($question, $options, $allowCustom, $default, $timeoutSeconds);
    }

    private function askText(
        string $question,
        string|int|null $default,
        ?float $timeoutSeconds,
    ): string|int|null {
        $prompt = $default === null
            ? $question . ': '
            : sprintf('%s [%s]: ', $question, (string) $default);
        $this->output->write($prompt);

        $line = $this->readLine($timeoutSeconds);
        if ($line === null) {
            return $default;
        }

        $line = rtrim($line, "\r\n");
        if ($line === '' && $default !== null) {
            return $default;
        }

        return $line;
    }

    /**
     * @param list<string> $options
     */
    private function askChoices(
        string $question,
        array $options,
        bool $allowCustom,
        string|int|null $default,
        ?float $timeoutSeconds,
    ): string|int|null {
        $count = count($options);

        $this->output->write($question . ":\n");
        foreach ($options as $index => $choice) {
            $this->output->writeln(sprintf('  %d) %s', $index + 1, $choice));
        }

        $prompt = $this->choicePrompt($allowCustom, $default);

        while (true) {
            $this->output->write($prompt);
            $line = $this->readLine($timeoutSeconds);
            if ($line === null) {
                return $default;
            }

            $line = rtrim($line, "\r\n");
            if ($line === '' && $default !== null) {
                return $default;
            }

            $trimmed = trim($line);
            if (preg_match('/^[0-9]+$/', $trimmed) === 1) {
                $number = (int) $trimmed;
                if ($number >= 1 && $number <= $count) {
                    return $number - 1;
                }
            }

            if ($allowCustom) {
                return $line;
            }

            if (!$this->input->isInteractive()) {
                throw new InvalidArgumentException(sprintf(
                    'Choice must be a number between 1 and %d.',
                    $count,
                ));
            }

            $this->output->writeln(sprintf('Please enter a number between 1 and %d.', $count));
        }
    }

    private function choicePrompt(bool $allowCustom, string|int|null $default): string
    {
        $label = $allowCustom ? 'Choice or text' : 'Choice';
        if ($default !== null) {
            $shown = is_int($default) ? (string) ($default + 1) : $default;
            $label .= ' [' . $shown . ']';
        }

        return $label . ': ';
    }

    private function readLine(?float $timeoutSeconds): ?string
    {
        if ($timeoutSeconds !== null && $this->input instanceof StreamInput) {
            return $this->input->readLine($timeoutSeconds);
        }

        return $this->input->readLine();
    }

    private function validateTimeout(?float $timeoutSeconds): void
    {
        if ($timeoutSeconds !== null && (!is_finite($timeoutSeconds) || $timeoutSeconds <= 0)) {
            throw new InvalidArgumentException('Timeout must be greater than 0 seconds.');
        }
    }

    /**
     * @param list<string> $options
     */
    private function validateDefault(string|int|null $default, array $options, bool $allowCustom): void
    {
        if ($default === null) {
            return;
        }

        if ($options === []) {
            if (is_int($default)) {
                throw new InvalidArgumentException('A default for a text prompt must be a string.');
            }

            return;
        }

        if (is_int($default)) {
            if ($default < 0 || $default >= count($options)) {
                throw new InvalidArgumentException('A choice default must be a zero-based option index.');
            }

            return;
        }

        if (!$allowCustom) {
            throw new InvalidArgumentException('A string default requires allowCustom for a choice prompt.');
        }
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
