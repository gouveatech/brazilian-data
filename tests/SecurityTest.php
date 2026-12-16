<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\BrazilianData\Tests;

use GouveaTech\BrazilianData\Cep;
use GouveaTech\BrazilianData\Cnpj;
use GouveaTech\BrazilianData\Cpf;
use GouveaTech\BrazilianData\Exception\InvalidValueException;
use GouveaTech\BrazilianData\Phone;
use GouveaTech\BrazilianData\PixKey;
use GouveaTech\BrazilianData\Reason;
use GouveaTech\BrazilianData\ValidationResult;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Input hygiene, privacy, immutability and the absence of global state and I/O.
 */
final class SecurityTest extends TestCase
{
    /**
     * @return array<string, array{\Closure(string): ValidationResult, string}>
     */
    public static function validators(): array
    {
        return [
            'CPF' => [static fn (string $v): ValidationResult => Cpf::validate($v), '12345678909'],
            'CNPJ' => [static fn (string $v): ValidationResult => Cnpj::validate($v), '12ABC34501DE35'],
            'CEP' => [static fn (string $v): ValidationResult => Cep::validate($v), '01310100'],
            'phone' => [static fn (string $v): ValidationResult => Phone::validate($v), '+5519999998888'],
            'Pix key' => [static fn (string $v): ValidationResult => PixKey::validate($v), 'pix@example.com'],
        ];
    }

    /**
     * @param \Closure(string): ValidationResult $validate
     */
    #[DataProvider('validators')]
    public function testEveryByteOutsidePrintableAsciiIsRefusedInEveryPosition(\Closure $validate, string $valid): void
    {
        self::assertTrue($validate($valid)->isValid());
        $bytes = [...range(0x00, 0x1F), ...range(0x7F, 0xFF)];
        foreach ($bytes as $byte) {
            foreach ([0, intdiv(strlen($valid), 2), strlen($valid)] as $position) {
                $input = substr($valid, 0, $position) . chr($byte) . substr($valid, $position);
                self::assertSame(Reason::InvalidCharacter, $validate($input)->reason(), sprintf('byte 0x%02X at %d', $byte, $position));
            }
        }
    }

    /**
     * @param \Closure(string): ValidationResult $validate
     */
    #[DataProvider('validators')]
    public function testHugeInputIsRefusedWithoutBeingScanned(\Closure $validate, string $valid): void
    {
        $huge = str_repeat($valid, intdiv(10_000_000, strlen($valid)));
        $start = hrtime(true);
        self::assertSame(Reason::TooLong, $validate($huge)->reason());
        self::assertSame(Reason::TooLong, $validate($huge . "\0")->reason());
        self::assertLessThan(0.05, (hrtime(true) - $start) / 1e9);
    }

    /**
     * @param \Closure(string): ValidationResult $validate
     */
    #[DataProvider('validators')]
    public function testOnlySurroundingAsciiSpacesAreRemoved(\Closure $validate, string $valid): void
    {
        self::assertSame($validate($valid)->value(), $validate('   ' . $valid . ' ')->value());
        foreach (["\t", "\n", "\r", "\v", "\f", "\u{00A0}", "\u{2007}", "\u{202F}", "\u{3000}", "\u{200B}", "\u{FEFF}"] as $space) {
            self::assertSame(Reason::InvalidCharacter, $validate($space . $valid)->reason());
            self::assertSame(Reason::InvalidCharacter, $validate($valid . $space)->reason());
        }
    }

    public function testExceptionMessagesNeverContainTheInput(): void
    {
        $inputs = [
            static fn () => Cpf::parse('98765432199'),
            static fn () => Cnpj::parse('12ABC34501DE99'),
            static fn () => Cnpj::parse('12abc34501de35'),
            static fn () => Cep::parse('987654321'),
            static fn () => Phone::parse('(19) 98765-432'),
            static fn () => Phone::parse('+12025550100'),
            static fn () => PixKey::parse('11999988850'),
            static fn () => PixKey::parse('secret.person@example..com'),
            static fn () => PixKey::parse(str_repeat('z', 70) . '@example.com'),
        ];
        $messages = array_map(static fn (Reason $r): string => $r->message(), Reason::cases());
        foreach ($inputs as $call) {
            try {
                $call();
                self::fail('No exception.');
            } catch (InvalidValueException $e) {
                $message = $e->getMessage();
                self::assertMatchesRegularExpression('/\AInvalid (CPF|CNPJ|CEP|phone number|Pix key): /', $message);
                $suffix = (string) preg_replace('/\AInvalid [^:]+: /', '', $message);
                self::assertContains($suffix, $messages);
                self::assertDoesNotMatchRegularExpression('/\d{3}|secret|zzz/', $message);
                self::assertNull($e->getPrevious());
            }
        }
    }

    public function testReasonMessagesAreGeneric(): void
    {
        foreach (Reason::cases() as $reason) {
            self::assertDoesNotMatchRegularExpression('/%|\{|\d{3}/', $reason->message());
            self::assertNotSame('', $reason->message());
            self::assertInstanceOf(\GouveaTech\BrazilianData\ErrorKind::class, $reason->kind());
        }
    }

    public function testLocaleDoesNotChangeTheResults(): void
    {
        $previous = setlocale(LC_ALL, '0');
        try {
            // Turkish dotless/dotted i and German locales; ignored when not installed.
            setlocale(LC_ALL, 'tr_TR.UTF-8', 'tr_TR', 'Turkish_Turkey.1254', 'Turkish', 'de_DE.UTF-8', 'de_DE', 'German');
            $digits = \GouveaTech\BrazilianData\Internal\Modulo11::digits('IIIIIIIIIIII', 9);
            self::assertSame('IIIIIIIIIIII' . $digits, Cnpj::normalize('iiiiiiiiiiii' . $digits, true));
            self::assertSame('pix.info@example.com', PixKey::normalize('PIX.INFO@EXAMPLE.COM'));
            self::assertSame('+5519999998888', Phone::normalize('(19) 99999-8888'));
        } finally {
            setlocale(LC_ALL, $previous === false ? 'C' : $previous);
        }
    }

    public function testNoStaticStateAndNoMutableProperties(): void
    {
        foreach (self::sourceClasses() as $class) {
            $reflection = new \ReflectionClass($class);
            if ($reflection->isInterface() || $reflection->isEnum()) {
                continue;
            }
            self::assertTrue($reflection->isFinal() || $reflection->isAbstract() || $class === \GouveaTech\BrazilianData\Exception\InvalidPixKeyException::class, $class . ' must be final');
            foreach ($reflection->getProperties() as $property) {
                if ($property->getDeclaringClass()->getName() !== $class) {
                    continue;
                }
                self::assertFalse($property->isStatic(), $class . '::$' . $property->getName() . ' is static');
                self::assertTrue($property->isReadOnly(), $class . '::$' . $property->getName() . ' is not readonly');
            }
            foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                self::assertDoesNotMatchRegularExpression('/\A(set|with|add|remove)[A-Z]/', $method->getName(), $class . '::' . $method->getName());
            }
            if (!$reflection->isAbstract() && $reflection->getConstructor() !== null && !$reflection->isSubclassOf(\Throwable::class)) {
                self::assertTrue($reflection->getConstructor()->isPrivate(), $class . ' must be built through its named constructors');
            }
        }
    }

    public function testSourceUsesNoExtensionBeyondTheCore(): void
    {
        // ctype, mbstring, iconv and intl are never used, so the library runs on a bare PHP
        // (ctype and iconv are compiled in on some builds; CI checks a PHP without mbstring and intl).
        $extensionCalls = '/\b(ctype_\w+|mb_\w+|iconv\w*|grapheme_\w+|idn_to_\w+|normalizer_\w+|transliterator_\w+)\s*\(|\b(Normalizer|Transliterator|Collator|NumberFormatter|IntlChar|Spoofchecker)\b/';
        foreach (self::sourceFiles() as $file) {
            self::assertDoesNotMatchRegularExpression($extensionCalls, (string) file_get_contents($file), $file);
        }
    }

    public function testSourceHasNoIoNetworkLoggingOrFloats(): void
    {
        $forbidden = '/\b(curl_\w+|fsockopen|stream_socket_\w+|file_get_contents|file_put_contents|fopen|fwrite|error_log|syslog|mail|exec|shell_exec|system|passthru|proc_open|popen|getenv|putenv|setlocale|ini_set|mt_rand|rand|random_\w+|floatval|round|intval|eval)\s*\(|\(float\)|\$_(GET|POST|SERVER|COOKIE|ENV|REQUEST)\b|static\s+\$/';
        foreach (self::sourceFiles() as $file) {
            $code = (string) file_get_contents($file);
            self::assertDoesNotMatchRegularExpression($forbidden, $code, $file);
        }
    }

    public function testRepeatedCallsAreIndependent(): void
    {
        self::assertTrue(Cnpj::isValid('12abc34501de35', true));
        self::assertFalse(Cnpj::isValid('12abc34501de35'));
        self::assertTrue(Cnpj::isValid('12abc34501de35', true));
        $input = ' 123.456.789-09 ';
        $copy = $input;
        Cpf::normalize($input);
        self::assertSame($copy, $input);
    }

    public function testClonesAreEqualAndIndependent(): void
    {
        $cpf = Cpf::parse('12345678909');
        $clone = clone $cpf;
        self::assertTrue($clone->equals($cpf));
        self::assertNotSame($clone, $cpf);
        self::assertSame('12345678909', $cpf->value());
    }

    /**
     * @return list<string>
     */
    private static function sourceFiles(): array
    {
        $root = dirname(__DIR__) . '/src';
        $files = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if ($file instanceof \SplFileInfo && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }
        sort($files);

        return $files;
    }

    /**
     * @return list<class-string>
     */
    private static function sourceClasses(): array
    {
        $root = dirname(__DIR__) . '/src';
        $classes = [];
        foreach (self::sourceFiles() as $file) {
            $relative = substr($file, strlen($root) + 1, -4);
            $class = 'GouveaTech\\BrazilianData\\' . str_replace(['/', '\\'], '\\', $relative);
            self::assertTrue(class_exists($class) || interface_exists($class) || enum_exists($class), $class);
            $classes[] = $class;
        }

        return $classes;
    }
}
