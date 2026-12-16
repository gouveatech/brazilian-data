<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\BrazilianData\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every PHP example published in the READMEs and in examples/ is executed, and its output is
 * compared with the text block that follows it (README) or with the expected-output comment at
 * the end of the file (examples/). Reference snippets without "<?php" are syntax-checked.
 */
final class DocumentationTest extends TestCase
{
    private const AUTOLOAD_LINE = "require __DIR__ . '/vendor/autoload.php';";

    /**
     * @return iterable<string, array{string, string, ?string}>
     */
    public static function readmeBlocks(): iterable
    {
        foreach (['README.md', 'README.pt-BR.md'] as $file) {
            $markdown = str_replace("\r\n", "\n", (string) file_get_contents(self::root() . '/' . $file));
            preg_match_all('/^```(\w+)\n(.*?)^```$/ms', $markdown, $blocks, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
            foreach ($blocks as $i => $block) {
                if ($block[1][0] !== 'php') {
                    continue;
                }
                $next = $blocks[$i + 1] ?? null;
                $expected = $next !== null && $next[1][0] === 'text' ? $next[2][0] : null;
                $line = substr_count(substr($markdown, 0, $block[0][1]), "\n") + 1;
                yield sprintf('%s line %d', $file, $line) => [$file, $block[2][0], $expected];
            }
        }
    }

    #[DataProvider('readmeBlocks')]
    public function testReadmeExample(string $file, string $code, ?string $expected): void
    {
        if (!str_starts_with($code, '<?php')) {
            self::assertNull($expected, 'A reference snippet must not be followed by an output block.');
            $this->assertValidSyntax("<?php\n" . $code);

            return;
        }
        self::assertStringContainsString(self::AUTOLOAD_LINE, $code, 'A runnable example must load the Composer autoloader.');
        self::assertNotNull($expected, 'A runnable example must be followed by a ```text block with its output.');
        self::assertSame($expected, $this->runExample($code));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function exampleFiles(): iterable
    {
        foreach (glob(self::root() . '/examples/*.php') ?: [] as $path) {
            yield basename($path) => [$path];
        }
    }

    #[DataProvider('exampleFiles')]
    public function testExampleFile(string $path): void
    {
        $code = str_replace("\r\n", "\n", (string) file_get_contents($path));
        if (preg_match('~/\* Expected output:\n(.*?)\*/\s*\z~s', $code, $match) !== 1) {
            self::fail('An example must end with its expected output.');
        }
        $code = str_replace("require __DIR__ . '/../vendor/autoload.php';", self::AUTOLOAD_LINE, $code);
        self::assertSame($match[1], $this->runExample($code));
    }

    public function testEveryReadmeHasRunnableExamples(): void
    {
        $count = 0;
        foreach (self::readmeBlocks() as [, $code]) {
            $count += str_starts_with($code, '<?php') ? 1 : 0;
        }
        self::assertGreaterThanOrEqual(12, $count);
        $examples = 0;
        foreach (self::exampleFiles() as $ignored) {
            $examples++;
        }
        self::assertGreaterThanOrEqual(3, $examples);
    }

    private function runExample(string $code): string
    {
        $autoload = var_export(self::root() . '/vendor/autoload.php', true);
        $script = tempnam(sys_get_temp_dir(), 'gtb');
        self::assertIsString($script);
        try {
            file_put_contents($script, str_replace(self::AUTOLOAD_LINE, 'require ' . $autoload . ';', $code));
            [$status, $output, $errors] = self::php([$script]);
        } finally {
            unlink($script);
        }
        self::assertSame('', $errors, 'The example wrote to stderr.');
        self::assertSame(0, $status, 'The example did not exit cleanly: ' . $output);

        return str_replace("\r\n", "\n", $output);
    }

    private function assertValidSyntax(string $code): void
    {
        $script = tempnam(sys_get_temp_dir(), 'gtb');
        self::assertIsString($script);
        try {
            file_put_contents($script, $code);
            [$status, $output] = self::php(['-l', $script]);
        } finally {
            unlink($script);
        }
        self::assertSame(0, $status, $output);
    }

    /**
     * @param list<string> $args
     *
     * @return array{int, string, string}
     */
    private static function php(array $args): array
    {
        $process = proc_open([PHP_BINARY, '-d', 'display_errors=stderr', '-d', 'error_reporting=-1', ...$args], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        self::assertIsResource($process);
        $output = (string) stream_get_contents($pipes[1]);
        $errors = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($process), $output, $errors];
    }

    private static function root(): string
    {
        return dirname(__DIR__);
    }
}
