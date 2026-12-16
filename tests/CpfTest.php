<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\BrazilianData\Tests;

use GouveaTech\BrazilianData\Cpf;
use GouveaTech\BrazilianData\Exception\BrazilianDataException;
use GouveaTech\BrazilianData\Exception\InvalidCpfException;
use GouveaTech\BrazilianData\Reason;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * All numbers are synthetic: their check digits were computed from arbitrary bases.
 */
final class CpfTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function validCpfs(): iterable
    {
        yield 'digits' => ['12345678909', '12345678909', '123.456.789-09'];
        yield 'mask' => ['123.456.789-09', '12345678909', '123.456.789-09'];
        yield 'leading zeros' => ['00000000191', '00000000191', '000.000.001-91'];
        yield 'leading zeros masked' => ['000.000.001-91', '00000000191', '000.000.001-91'];
        yield 'leading zero' => ['01987654366', '01987654366', '019.876.543-66'];
        yield 'first check digit 0' => ['98765432100', '98765432100', '987.654.321-00'];
        yield 'surrounding spaces' => ['  111.444.777-35 ', '11144477735', '111.444.777-35'];
        yield 'another' => ['11144477735', '11144477735', '111.444.777-35'];
    }

    #[DataProvider('validCpfs')]
    public function testValid(string $input, string $canonical, string $formatted): void
    {
        self::assertTrue(Cpf::isValid($input));
        self::assertSame($canonical, Cpf::normalize($input));
        self::assertSame($formatted, Cpf::format($input));
        $result = Cpf::validate($input);
        self::assertTrue($result->isValid());
        self::assertSame($canonical, $result->value());
        self::assertNull($result->reason());
        self::assertNull($result->message());
        $cpf = Cpf::parse($input);
        self::assertSame($canonical, $cpf->value());
        self::assertSame($canonical, (string) $cpf);
        self::assertSame($formatted, $cpf->formatted());
        self::assertTrue($cpf->equals(Cpf::parse($formatted)));
        self::assertNotNull(Cpf::tryParse($input));
    }

    #[DataProvider('validCpfs')]
    public function testRoundTrip(string $input, string $canonical, string $formatted): void
    {
        self::assertSame($canonical, Cpf::normalize(Cpf::format($input)));
        self::assertSame($formatted, Cpf::format(Cpf::normalize($input)));
    }

    /**
     * @return iterable<string, array{string, Reason}>
     */
    public static function invalidCpfs(): iterable
    {
        yield 'empty' => ['', Reason::Empty];
        yield 'only spaces' => ['   ', Reason::Empty];
        yield 'wrong first check digit' => ['12345678919', Reason::InvalidCheckDigits];
        yield 'wrong second check digit' => ['12345678908', Reason::InvalidCheckDigits];
        yield 'swapped check digits' => ['12345678990', Reason::InvalidCheckDigits];
        yield 'masked, wrong check digits' => ['123.456.789-10', Reason::InvalidCheckDigits];
        yield 'leading zeros lost' => ['191', Reason::InvalidFormat];
        yield '10 digits' => ['1234567890', Reason::InvalidFormat];
        yield '12 digits' => ['123456789090', Reason::InvalidFormat];
        yield 'partial mask' => ['123.456.78909', Reason::InvalidFormat];
        yield 'mask without hyphen' => ['123.456.789.09', Reason::InvalidFormat];
        yield 'spaces inside' => ['123 456 789 09', Reason::InvalidFormat];
        yield 'hyphens only' => ['123-456-789-09', Reason::InvalidFormat];
        yield 'slash' => ['123456789/09', Reason::InvalidCharacter];
        yield 'letters' => ['1234567890A', Reason::InvalidCharacter];
        yield 'comma' => ['123,456,789-09', Reason::InvalidCharacter];
        yield '15 digits' => [str_repeat('1', 15), Reason::InvalidFormat];
        yield 'too long' => [str_repeat('1', 33), Reason::TooLong];
        yield 'tab' => ["\t12345678909", Reason::InvalidCharacter];
        yield 'line break' => ["12345678909\n", Reason::InvalidCharacter];
        yield 'NUL' => ["12345678909\0", Reason::InvalidCharacter];
        yield 'full-width digit' => ["1234567890\u{FF19}", Reason::InvalidCharacter];
        yield 'zero-width space' => ["123456789\u{200B}09", Reason::InvalidCharacter];
        yield 'non-breaking space' => ["\u{00A0}12345678909", Reason::InvalidCharacter];
        yield 'Arabic-Indic digit' => ["1234567890\u{0669}", Reason::InvalidCharacter];
        yield 'invalid UTF-8' => ["12345678909\xC3", Reason::InvalidCharacter];
    }

    #[DataProvider('invalidCpfs')]
    public function testInvalid(string $input, Reason $reason): void
    {
        self::assertFalse(Cpf::isValid($input));
        self::assertNull(Cpf::tryParse($input));
        $result = Cpf::validate($input);
        self::assertFalse($result->isValid());
        self::assertNull($result->value());
        self::assertSame($reason, $result->reason());
        try {
            Cpf::parse($input);
            self::fail('No exception.');
        } catch (InvalidCpfException $e) {
            self::assertSame($reason, $e->reason());
            self::assertInstanceOf(BrazilianDataException::class, $e);
            self::assertInstanceOf(\InvalidArgumentException::class, $e);
            self::assertStringStartsWith('Invalid CPF: ', $e->getMessage());
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function repeated(): iterable
    {
        foreach (range(0, 9) as $digit) {
            $digits = str_repeat((string) $digit, 11);
            yield $digits => [$digits];
            yield substr($digits, 0, 3) . '.' . substr($digits, 3, 3) . '.' . substr($digits, 6, 3) . '-' . substr($digits, 9) => [$digits];
        }
    }

    #[DataProvider('repeated')]
    public function testRepeatedSequencesAreRefusedAlthoughTheirCheckDigitsMatch(string $input): void
    {
        self::assertSame(Reason::RepeatedDigits, Cpf::validate($input)->reason());
    }

    public function testExceptionsFromNormalizeAndFormat(): void
    {
        foreach ([static fn () => Cpf::normalize('12345678900'), static fn () => Cpf::format('12345678900')] as $call) {
            try {
                $call();
                self::fail('No exception.');
            } catch (InvalidCpfException $e) {
                self::assertSame(Reason::InvalidCheckDigits, $e->reason());
            }
        }
    }

    public function testEveryCheckDigitIsVerified(): void
    {
        // Changing any single digit of a valid CPF makes it invalid.
        $valid = '11144477735';
        for ($position = 0; $position < 11; $position++) {
            for ($digit = 0; $digit <= 9; $digit++) {
                $changed = $valid;
                $changed[$position] = (string) $digit;
                if ($changed !== $valid) {
                    self::assertFalse(Cpf::isValid($changed), $changed);
                }
            }
        }
    }
}
