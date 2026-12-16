<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\BrazilianData\Tests;

use GouveaTech\BrazilianData\Cnpj;
use GouveaTech\BrazilianData\Exception\BrazilianDataException;
use GouveaTech\BrazilianData\Exception\InvalidCnpjException;
use GouveaTech\BrazilianData\Internal\Modulo11;
use GouveaTech\BrazilianData\Reason;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Official vectors come from the Receita Federal ("Perguntas e Respostas - CNPJ Alfanumérico",
 * questions 14, 17 and 23) and from the Serpro document "Cálculo dos dígitos verificadores de
 * CNPJ alfanumérico". The other numbers are synthetic.
 */
final class CnpjTest extends TestCase
{
    public function testOfficialAlphanumericVectorStepByStep(): void
    {
        // Receita Federal, question 14, and Serpro, sections 1.1 and 1.2: 12.ABC.345/01DE-35.
        $values = array_map(static fn (string $c): int => ord($c) - 48, str_split('12ABC34501DE'));
        self::assertSame([1, 2, 17, 18, 19, 3, 4, 5, 0, 1, 20, 21], $values);
        $weights = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $sum = array_sum(array_map(static fn (int $v, int $w): int => $v * $w, $values, $weights));
        self::assertSame(459, $sum);
        self::assertSame(8, $sum % 11);
        self::assertSame('3', Modulo11::digit('12ABC34501DE', 9));

        $values[] = 3;
        $weights = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $sum = array_sum(array_map(static fn (int $v, int $w): int => $v * $w, $values, $weights));
        self::assertSame(424, $sum);
        self::assertSame(6, $sum % 11);
        self::assertSame('5', Modulo11::digit('12ABC34501DE3', 9));

        self::assertTrue(Cnpj::isValid('12.ABC.345/01DE-35'));
        self::assertTrue(Cnpj::isValid('12ABC34501DE35'));
        self::assertSame('12.ABC.345/01DE-35', Cnpj::format('12ABC34501DE35'));
        self::assertSame('12ABC34501DE35', Cnpj::normalize('12.ABC.345/01DE-35'));
    }

    public function testConversionTableIsAsciiMinus48(): void
    {
        // Receita Federal, question 14: "0".."9" = 48..57 and "A".."Z" = 65..90, minus 48.
        foreach (str_split('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ') as $character) {
            $expected = $character <= '9' ? (int) $character : 17 + strpos('ABCDEFGHIJKLMNOPQRSTUVWXYZ', $character);
            self::assertSame($expected, ord($character) - 48);
        }
        self::assertSame(17, ord('A') - 48);
        self::assertSame(42, ord('Z') - 48);
        // A base-36 reading would make A = 10: it gives other check digits.
        self::assertNotSame('35', self::base36CheckDigits('12ABC34501DE'));
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function receitaFederalExamples(): iterable
    {
        yield 'question 17, numeric head office' => ['12.345.678/0001-95', true];
        yield 'question 23, Ex2, letter in the order number' => ['AA345678/000A-29', false];
        yield 'question 23, Ex2, normalized' => ['AA345678000A29', true];
        yield 'question 23, Ex3, numeric root, alphanumeric order' => ['12.345.678/000A-08', true];
        // Ex1 is printed as AA345678/0003-29; module 11 gives 86 for AA3456780003, so the
        // printed check digits do not match the published algorithm.
        yield 'question 23, Ex1 as printed' => ['AA345678000329', false];
        yield 'question 23, Ex1 with computed digits' => ['AA345678000386', true];
    }

    #[DataProvider('receitaFederalExamples')]
    public function testReceitaFederalExamples(string $input, bool $valid): void
    {
        self::assertSame($valid, Cnpj::isValid($input));
    }

    public function testExamplePrintedWithoutTheRootMaskIsRefusedAsAFormat(): void
    {
        // "AA345678/000A-29" (question 23) mixes an unmasked root with a masked order number:
        // it is not one of the two accepted forms, even though its digits are valid.
        self::assertSame(Reason::InvalidFormat, Cnpj::validate('AA345678/000A-29')->reason());
    }

    /**
     * @return iterable<string, array{string, string, string, bool}>
     */
    public static function validCnpjs(): iterable
    {
        yield 'alphanumeric' => ['12ABC34501DE35', '12ABC34501DE35', '12.ABC.345/01DE-35', true];
        yield 'alphanumeric masked' => ['12.ABC.345/01DE-35', '12ABC34501DE35', '12.ABC.345/01DE-35', true];
        yield 'numeric' => ['12345678000195', '12345678000195', '12.345.678/0001-95', false];
        yield 'numeric masked' => ['12.345.678/0001-95', '12345678000195', '12.345.678/0001-95', false];
        yield 'leading zeros' => ['00000000000191', '00000000000191', '00.000.000/0001-91', false];
        yield 'all letters' => ['ABCDEFGHIJKL80', 'ABCDEFGHIJKL80', 'AB.CDE.FGH/IJKL-80', true];
        yield 'interleaved' => ['0A1B2C3D4E5F23', '0A1B2C3D4E5F23', '0A.1B2.C3D/4E5F-23', true];
        yield 'Z at both ends' => ['Z0000000000Z31', 'Z0000000000Z31', 'Z0.000.000/000Z-31', true];
        yield 'twelve Z' => ['ZZZZZZZZZZZZ62', 'ZZZZZZZZZZZZ62', 'ZZ.ZZZ.ZZZ/ZZZZ-62', true];
        yield 'check digits 00' => ['98765432000A00', '98765432000A00', '98.765.432/000A-00', true];
        yield 'letter only in the order' => ['11222333000A96', '11222333000A96', '11.222.333/000A-96', true];
        yield 'surrounding spaces' => [' 12.ABC.345/01DE-35  ', '12ABC34501DE35', '12.ABC.345/01DE-35', true];
    }

    #[DataProvider('validCnpjs')]
    public function testValid(string $input, string $canonical, string $formatted, bool $alphanumeric): void
    {
        self::assertTrue(Cnpj::isValid($input));
        self::assertSame($canonical, Cnpj::normalize($input));
        self::assertSame($formatted, Cnpj::format($input));
        self::assertSame($canonical, Cnpj::validate($input)->value());
        $cnpj = Cnpj::parse($input);
        self::assertSame($canonical, $cnpj->value());
        self::assertSame($canonical, (string) $cnpj);
        self::assertSame($formatted, $cnpj->formatted());
        self::assertSame($alphanumeric, $cnpj->isAlphanumeric());
        self::assertSame(substr($canonical, 0, 8), $cnpj->root());
        self::assertSame(substr($canonical, 8, 4), $cnpj->order());
        self::assertSame(substr($canonical, 12), $cnpj->checkDigits());
        self::assertTrue($cnpj->equals(Cnpj::parse($formatted)));
        self::assertNotNull(Cnpj::tryParse($input));
        // Round trip.
        self::assertSame($canonical, Cnpj::normalize(Cnpj::format($input)));
        self::assertSame($formatted, Cnpj::format(Cnpj::normalize($input)));
    }

    /**
     * @return iterable<string, array{string, Reason}>
     */
    public static function invalidCnpjs(): iterable
    {
        yield 'empty' => ['', Reason::Empty];
        yield 'wrong check digits' => ['12ABC34501DE36', Reason::InvalidCheckDigits];
        yield 'wrong first check digit' => ['12ABC34501DE45', Reason::InvalidCheckDigits];
        yield 'numeric, wrong check digits' => ['12345678000196', Reason::InvalidCheckDigits];
        yield 'masked, wrong check digits' => ['12.345.678/0001-59', Reason::InvalidCheckDigits];
        yield 'letter in the first check digit' => ['12ABC34501DEA5', Reason::InvalidFormat];
        yield 'letter in the second check digit' => ['12ABC34501DE3A', Reason::InvalidFormat];
        yield 'letters in both check digits, masked' => ['12.ABC.345/01DE-AB', Reason::InvalidFormat];
        yield 'leading zeros lost' => ['191', Reason::InvalidFormat];
        yield '13 characters' => ['2ABC34501DE35', Reason::InvalidFormat];
        yield '15 characters' => ['112ABC34501DE35', Reason::InvalidFormat];
        yield 'partial mask' => ['12ABC345/01DE-35', Reason::InvalidFormat];
        yield 'mask with wrong separators' => ['12-ABC-345.01DE/35', Reason::InvalidFormat];
        yield 'spaces inside' => ['12 ABC 345 01DE 35', Reason::InvalidFormat];
        yield 'all zeros' => ['00000000000000', Reason::RepeatedDigits];
        yield 'all zeros masked' => ['00.000.000/0000-00', Reason::RepeatedDigits];
        yield 'underscore' => ['12ABC34501DE_5', Reason::InvalidCharacter];
        yield 'asterisk' => ['12ABC345*1DE35', Reason::InvalidCharacter];
        yield '19 characters' => [str_repeat('A', 19), Reason::InvalidFormat];
        yield 'too long' => [str_repeat('A', 33), Reason::TooLong];
        yield 'accented letter' => ["12\u{00C1}BC34501DE35", Reason::InvalidCharacter];
        yield 'Cyrillic A' => ["12\u{0410}BC34501DE35", Reason::InvalidCharacter];
        yield 'Greek Alpha' => ["12\u{0391}BC34501DE35", Reason::InvalidCharacter];
        yield 'full-width A' => ["12\u{FF21}BC34501DE35", Reason::InvalidCharacter];
        yield 'Latin small capital A' => ["12\u{1D00}BC34501DE35", Reason::InvalidCharacter];
        yield 'mathematical bold A' => ["12\u{1D400}BC34501DE35", Reason::InvalidCharacter];
        yield 'combining acute accent' => ["12A\u{0301}BC34501DE35", Reason::InvalidCharacter];
        yield 'soft hyphen' => ["12ABC345\u{00AD}01DE35", Reason::InvalidCharacter];
        yield 'zero-width joiner' => ["12ABC34501\u{200D}DE35", Reason::InvalidCharacter];
        yield 'right-to-left override' => ["\u{202E}12ABC34501DE35", Reason::InvalidCharacter];
        yield 'BOM' => ["\u{FEFF}12ABC34501DE35", Reason::InvalidCharacter];
        yield 'NUL' => ["12ABC34501DE35\0", Reason::InvalidCharacter];
        yield 'DEL' => ["12ABC34501DE35\x7F", Reason::InvalidCharacter];
    }

    #[DataProvider('invalidCnpjs')]
    public function testInvalid(string $input, Reason $reason): void
    {
        self::assertFalse(Cnpj::isValid($input));
        self::assertFalse(Cnpj::isValid($input, acceptLowercase: true));
        self::assertNull(Cnpj::tryParse($input));
        self::assertSame($reason, Cnpj::validate($input)->reason());
        try {
            Cnpj::parse($input);
            self::fail('No exception.');
        } catch (InvalidCnpjException $e) {
            self::assertSame($reason, $e->reason());
            self::assertInstanceOf(BrazilianDataException::class, $e);
            self::assertStringStartsWith('Invalid CNPJ: ', $e->getMessage());
        }
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function lowercase(): iterable
    {
        yield 'all lowercase' => ['12abc34501de35', '12ABC34501DE35'];
        yield 'mixed case' => ['12aBc34501dE35', '12ABC34501DE35'];
        yield 'masked' => ['12.abc.345/01de-35', '12ABC34501DE35'];
        yield 'one letter' => ['11222333000a96', '11222333000A96'];
    }

    #[DataProvider('lowercase')]
    public function testLowercaseOnlyWithExplicitNormalization(string $input, string $canonical): void
    {
        self::assertFalse(Cnpj::isValid($input));
        self::assertSame(Reason::LowercaseNotAllowed, Cnpj::validate($input)->reason());
        self::assertTrue(Cnpj::isValid($input, acceptLowercase: true));
        self::assertSame($canonical, Cnpj::normalize($input, acceptLowercase: true));
        self::assertSame($canonical, Cnpj::parse($input, true)->value());
        self::assertNotNull(Cnpj::tryParse($input, true));
        self::assertSame(Cnpj::format($canonical), Cnpj::format($input, true));
        self::assertSame($canonical, Cnpj::validate($input, true)->value());
    }

    public function testLowercaseWithWrongCheckDigitsReportsTheCheckDigitsOnceAccepted(): void
    {
        self::assertSame(Reason::LowercaseNotAllowed, Cnpj::validate('12abc34501de36')->reason());
        self::assertSame(Reason::InvalidCheckDigits, Cnpj::validate('12abc34501de36', true)->reason());
    }

    public function testEveryLetterIsAllowedInEveryOneOfTheFirstTwelvePositions(): void
    {
        $base = '000000000000';
        foreach (str_split('ABCDEFGHIJKLMNOPQRSTUVWXYZ') as $letter) {
            for ($position = 0; $position < 12; $position++) {
                $characters = $base;
                $characters[$position] = $letter;
                $cnpj = $characters . self::referenceCheckDigits($characters);
                self::assertTrue(Cnpj::isValid($cnpj), $cnpj);
                self::assertTrue(Cnpj::parse($cnpj)->isAlphanumeric());
            }
        }
    }

    public function testEveryLetterIsRefusedInTheCheckDigitPositions(): void
    {
        foreach (str_split('ABCDEFGHIJKLMNOPQRSTUVWXYZ') as $letter) {
            self::assertSame(Reason::InvalidFormat, Cnpj::validate('12ABC34501DE' . $letter . '5')->reason());
            self::assertSame(Reason::InvalidFormat, Cnpj::validate('12ABC34501DE3' . $letter)->reason());
        }
    }

    public function testSingleCharacterChangesFollowTheOfficialAlgorithm(): void
    {
        // Every single-character change is checked against the independent implementation.
        $valid = '12ABC34501DE35';
        $alphabet = str_split('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ');
        $undetected = 0;
        for ($position = 0; $position < 14; $position++) {
            foreach ($position < 12 ? $alphabet : str_split('0123456789') as $character) {
                $changed = $valid;
                $changed[$position] = $character;
                if ($changed === $valid) {
                    continue;
                }
                $expected = self::referenceCheckDigits(substr($changed, 0, 12)) === substr($changed, 12);
                self::assertSame($expected, Cnpj::isValid($changed), $changed);
                $undetected += $expected ? 1 : 0;
            }
        }
        // Characters whose values (ASCII - 48) differ by a multiple of 11 have the same weight in
        // module 11, so the official check digits cannot tell them apart. All digit changes are
        // detected; only some letter substitutions are not.
        self::assertGreaterThan(0, $undetected);
    }

    public function testSubstitutionsTheOfficialCheckDigitsCannotDetect(): void
    {
        // "1" is worth 1 and "G" is worth 23: 23 - 1 = 22 = 2 x 11.
        self::assertTrue(Cnpj::isValid('12ABC34501DE35'));
        self::assertTrue(Cnpj::isValid('G2ABC34501DE35'));
        // A digit replaced by another digit is always detected.
        for ($position = 0; $position < 12; $position++) {
            foreach (str_split('0123456789') as $digit) {
                $changed = '12345678000195';
                $changed[$position] = $digit;
                if ($changed !== '12345678000195') {
                    self::assertFalse(Cnpj::isValid($changed), $changed);
                }
            }
        }
    }

    public function testNumericCnpjsKeepTheTraditionalAlgorithm(): void
    {
        // The traditional numeric algorithm (weights 5..2, 9..2 and 6..2, 9..2 on the digits)
        // and the alphanumeric one agree on every numeric CNPJ, because "0".."9" are worth 0..9.
        mt_srand(20260716);
        for ($i = 0; $i < 2000; $i++) {
            $base = str_pad((string) mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT) . str_pad((string) mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
            $digits = self::numericCheckDigits($base);
            self::assertSame($digits, Modulo11::digits($base, 9));
            self::assertTrue(Cnpj::isValid($base . $digits));
        }
    }

    public function testAgreesWithAnIndependentImplementation(): void
    {
        mt_srand(20261216);
        $alphabet = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        for ($i = 0; $i < 2000; $i++) {
            $base = '';
            for ($j = 0; $j < 12; $j++) {
                $base .= $alphabet[mt_rand(0, 35)];
            }
            $digits = self::referenceCheckDigits($base);
            self::assertSame($digits, Modulo11::digits($base, 9));
            self::assertTrue(Cnpj::isValid($base . $digits));
            $wrong = (string) (((int) $digits[1] + 1) % 10);
            self::assertFalse(Cnpj::isValid($base . $digits[0] . $wrong));
        }
    }

    /**
     * Written from the Serpro text, independently of Modulo11: explicit weight tables.
     */
    private static function referenceCheckDigits(string $base): string
    {
        $first = self::weighted($base, [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]);

        return $first . self::weighted($base . $first, [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]);
    }

    /**
     * @param list<int> $weights
     */
    private static function weighted(string $characters, array $weights): string
    {
        $sum = 0;
        foreach ($weights as $i => $weight) {
            $sum += (ord($characters[$i]) - 48) * $weight;
        }
        $remainder = $sum % 11;

        return $remainder === 0 || $remainder === 1 ? '0' : (string) (11 - $remainder);
    }

    private static function numericCheckDigits(string $base): string
    {
        $sum = 0;
        foreach ([5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2] as $i => $weight) {
            $sum += (int) $base[$i] * $weight;
        }
        $first = $sum % 11 < 2 ? 0 : 11 - $sum % 11;
        $sum = 0;
        foreach ([6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2] as $i => $weight) {
            $sum += (int) ($base . $first)[$i] * $weight;
        }
        $second = $sum % 11 < 2 ? 0 : 11 - $sum % 11;

        return $first . $second;
    }

    private static function base36CheckDigits(string $base): string
    {
        $values = array_values(array_map(static fn (string $c): int => (int) base_convert($c, 36, 10), str_split($base)));
        $first = self::base36Digit($values, [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]);
        $second = self::base36Digit([...$values, $first], [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]);

        return $first . $second;
    }

    /**
     * @param list<int> $values
     * @param list<int> $weights
     */
    private static function base36Digit(array $values, array $weights): int
    {
        $sum = 0;
        foreach ($weights as $i => $weight) {
            $sum += $values[$i] * $weight;
        }

        return $sum % 11 < 2 ? 0 : 11 - $sum % 11;
    }
}
