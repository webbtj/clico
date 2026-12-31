<?php

declare(strict_types=1);

namespace Webbtj\Clico\Tests;

use PHPUnit\Framework\TestCase;
use RuntimeException;

final class BaselineTest extends TestCase
{
    public function testComposerRequiresOnlyPhp83(): void
    {
        $contents = file_get_contents(__DIR__ . '/../composer.json');
        self::assertIsString($contents);

        $manifest = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($manifest)) {
            throw new RuntimeException('composer.json must decode to an object.');
        }

        self::assertSame(['php' => '^8.3'], $manifest['require'] ?? null);
    }

    public function testLicenseIsMit(): void
    {
        $license = file_get_contents(__DIR__ . '/../LICENSE');
        self::assertIsString($license);
        self::assertStringStartsWith("MIT License\n", $license);
    }
}
