<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\BrazilianData\Tests;

use GouveaTech\BrazilianData\Exception\BrazilianDataException;
use GouveaTech\BrazilianData\Exception\InvalidCpfException;
use GouveaTech\BrazilianData\Exception\InvalidValueException;
use PHPUnit\Framework\TestCase;

/**
 * The package was renamed in 0.2.0 (gouveatech/brazil, GouveaTech\Brazil, BrazilException).
 * The old identity may only appear where the rename itself is documented.
 */
final class IdentityTest extends TestCase
{
    private const ROOT = __DIR__ . '/..';

    /** Files that document the rename and therefore name the old identity on purpose. */
    private const MIGRATION_NOTES = ['CHANGELOG.md', 'README.md', 'README.pt-BR.md', 'SECURITY.md'];

    public function testComposerIdentity(): void
    {
        $composer = json_decode((string) file_get_contents(self::ROOT . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($composer);
        self::assertSame('gouveatech/brazilian-data', $composer['name']);
        $autoload = $composer['autoload'];
        self::assertIsArray($autoload);
        self::assertSame(['GouveaTech\\BrazilianData\\' => 'src/'], $autoload['psr-4']);
        self::assertSame('https://github.com/gouveatech/brazilian-data', $composer['homepage']);
    }

    public function testOldNamesAreGoneFromTheApi(): void
    {
        self::assertFalse(class_exists('GouveaTech\\Brazil\\Cpf'));
        self::assertFalse(interface_exists('GouveaTech\\Brazil\\Exception\\BrazilException'));
        self::assertFalse(interface_exists('GouveaTech\\BrazilianData\\Exception\\BrazilException'));
        self::assertTrue(interface_exists(BrazilianDataException::class));
        self::assertTrue((new \ReflectionClass(InvalidCpfException::class))->implementsInterface(BrazilianDataException::class));
        self::assertSame(\InvalidArgumentException::class, get_parent_class(InvalidValueException::class));
    }

    public function testNoOldIdentityOutsideTheMigrationNotes(): void
    {
        $old = '/GouveaTech\\\\+Brazil(?![A-Za-z])|\bBrazilException\b|gouveatech\/brazil(?![\w-])|GouveaTech Brazil(?![a-z])/';
        $checked = 0;
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::ROOT, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            \assert($file instanceof \SplFileInfo);
            $relative = str_replace('\\', '/', substr($file->getPathname(), \strlen(self::ROOT) + 1));
            if (preg_match('#^(vendor|\.git|\.phpunit\.cache|\.gt-agentes)/#', $relative) === 1
                || \in_array($relative, self::MIGRATION_NOTES, true)
                || $relative === 'tests/IdentityTest.php'
                || $relative === 'composer.lock'
                || !preg_match('/\.(php|md|json|yml|dist|neon)$/', $relative)) {
                continue;
            }
            ++$checked;
            self::assertDoesNotMatchRegularExpression($old, (string) file_get_contents($file->getPathname()), $relative);
        }
        self::assertGreaterThan(30, $checked);
    }

    public function testMigrationNotesNameBothIdentities(): void
    {
        foreach (['README.md', 'README.pt-BR.md'] as $readme) {
            $text = (string) file_get_contents(self::ROOT . '/' . $readme);
            self::assertStringContainsString('composer require gouveatech/brazilian-data', $text);
            self::assertStringContainsString('`gouveatech/brazil`', $text);
            self::assertStringContainsString('`BrazilianDataException`', $text);
        }
    }
}
