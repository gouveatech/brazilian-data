<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\BrazilianData\Tests;

use GouveaTech\BrazilianData\Cep;
use GouveaTech\BrazilianData\Exception\BrazilianDataException;
use GouveaTech\BrazilianData\Exception\InvalidCepException;
use GouveaTech\BrazilianData\Reason;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CepTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function validCeps(): iterable
    {
        yield 'digits' => ['13165000', '13165000', '13165-000'];
        yield 'mask' => ['13165-000', '13165000', '13165-000'];
        yield 'leading zero' => ['01310100', '01310100', '01310-100'];
        yield 'leading zero masked' => ['01310-100', '01310100', '01310-100'];
        yield 'region 9' => ['99999-999', '99999999', '99999-999'];
        yield 'surrounding spaces' => [' 70040-010 ', '70040010', '70040-010'];
        // Structural validation only: no claim that the address exists.
        yield 'all zeros, structurally valid' => ['00000-000', '00000000', '00000-000'];
    }

    #[DataProvider('validCeps')]
    public function testValid(string $input, string $canonical, string $formatted): void
    {
        self::assertTrue(Cep::isValid($input));
        self::assertSame($canonical, Cep::normalize($input));
        self::assertSame($formatted, Cep::format($input));
        self::assertSame($canonical, Cep::validate($input)->value());
        $cep = Cep::parse($input);
        self::assertSame($canonical, $cep->value());
        self::assertSame($canonical, (string) $cep);
        self::assertSame($formatted, $cep->formatted());
        self::assertTrue($cep->equals(Cep::parse($formatted)));
        self::assertNotNull(Cep::tryParse($input));
        self::assertSame($canonical, Cep::normalize(Cep::format($input)));
        self::assertSame($formatted, Cep::format(Cep::normalize($input)));
    }

    /**
     * @return iterable<string, array{string, Reason}>
     */
    public static function invalidCeps(): iterable
    {
        yield 'empty' => ['', Reason::Empty];
        yield 'leading zero lost' => ['1310100', Reason::InvalidFormat];
        yield '9 digits' => ['131650001', Reason::InvalidFormat];
        yield 'hyphen in the wrong place' => ['1316-5000', Reason::InvalidFormat];
        yield 'two hyphens' => ['13165--000', Reason::InvalidFormat];
        yield 'space instead of hyphen' => ['13165 000', Reason::InvalidFormat];
        yield 'dot (old notation)' => ['13.165-000', Reason::InvalidCharacter];
        yield 'letters' => ['13165-00A', Reason::InvalidCharacter];
        yield 'one digit too many' => ['13165-0000', Reason::InvalidFormat];
        yield 'too long' => [str_repeat('1', 33), Reason::TooLong];
        yield 'en dash' => ["13165\u{2013}000", Reason::InvalidCharacter];
        yield 'non-breaking hyphen' => ["13165\u{2011}000", Reason::InvalidCharacter];
        yield 'full-width digits' => ["\u{FF11}3165000", Reason::InvalidCharacter];
        yield 'NUL' => ["13165000\0", Reason::InvalidCharacter];
        yield 'line break' => ["13165000\r\n", Reason::InvalidCharacter];
    }

    #[DataProvider('invalidCeps')]
    public function testInvalid(string $input, Reason $reason): void
    {
        self::assertFalse(Cep::isValid($input));
        self::assertNull(Cep::tryParse($input));
        self::assertSame($reason, Cep::validate($input)->reason());
        try {
            Cep::parse($input);
            self::fail('No exception.');
        } catch (InvalidCepException $e) {
            self::assertSame($reason, $e->reason());
            self::assertInstanceOf(BrazilianDataException::class, $e);
            self::assertStringStartsWith('Invalid CEP: ', $e->getMessage());
        }
    }
}
