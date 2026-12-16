<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\BrazilianData\Tests;

use GouveaTech\BrazilianData\Exception\AmbiguousPixKeyException;
use GouveaTech\BrazilianData\Exception\BrazilianDataException;
use GouveaTech\BrazilianData\Exception\InvalidPixKeyException;
use GouveaTech\BrazilianData\PixKey;
use GouveaTech\BrazilianData\PixKeyType;
use GouveaTech\BrazilianData\Reason;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Formats from the Manual Operacional do DICT (Banco Central, version 8.5, section 1) and the
 * DICT API specification. All keys are synthetic.
 */
final class PixKeyTest extends TestCase
{
    /** Valid CPF (check digits) and valid mobile number (area code 11, 9 digits starting with 9). */
    private const CPF_AND_MOBILE = '11999988850';

    /**
     * @return iterable<string, array{string, PixKeyType, string}>
     */
    public static function identifiedKeys(): iterable
    {
        yield 'CPF' => ['12345678909', PixKeyType::Cpf, '12345678909'];
        yield 'CPF masked' => ['123.456.789-09', PixKeyType::Cpf, '12345678909'];
        yield 'CPF with leading zeros' => ['00000000191', PixKeyType::Cpf, '00000000191'];
        yield 'numeric CNPJ' => ['12345678000195', PixKeyType::Cnpj, '12345678000195'];
        yield 'numeric CNPJ masked' => ['12.345.678/0001-95', PixKeyType::Cnpj, '12345678000195'];
        yield 'alphanumeric CNPJ' => ['12ABC34501DE35', PixKeyType::Cnpj, '12ABC34501DE35'];
        yield 'alphanumeric CNPJ masked' => ['12.ABC.345/01DE-35', PixKeyType::Cnpj, '12ABC34501DE35'];
        yield 'phone E.164' => ['+5519999998888', PixKeyType::Phone, '+5519999998888'];
        yield 'phone international with spaces' => ['+55 19 99999-8888', PixKeyType::Phone, '+5519999998888'];
        yield 'phone national presentation' => ['(19) 99999-8888', PixKeyType::Phone, '+5519999998888'];
        yield 'phone digits, not a valid CPF' => ['19999998888', PixKeyType::Phone, '+5519999998888'];
        yield 'e-mail' => ['pix@example.com.br', PixKeyType::Email, 'pix@example.com.br'];
        yield 'e-mail, uppercase lowered' => ['Contato.Loja@Example.COM', PixKeyType::Email, 'contato.loja@example.com'];
        yield 'e-mail, DICT example' => ['pix@bcb.gov.br', PixKeyType::Email, 'pix@bcb.gov.br'];
        yield 'e-mail, special characters' => ["a.b!c#d\$e&f'g*h+i/j=k?l^m_n`o{p|q}r~s-t@example.org", PixKeyType::Email, "a.b!c#d\$e&f'g*h+i/j=k?l^m_n`o{p|q}r~s-t@example.org"];
        yield 'EVP' => ['123e4567-e89b-12d3-a456-426655440000', PixKeyType::Evp, '123e4567-e89b-12d3-a456-426655440000'];
        yield 'EVP version 4' => ['f47ac10b-58cc-4372-a567-0e02b2c3d479', PixKeyType::Evp, 'f47ac10b-58cc-4372-a567-0e02b2c3d479'];
        yield 'EVP uppercase lowered' => ['F47AC10B-58CC-4372-A567-0E02B2C3D479', PixKeyType::Evp, 'f47ac10b-58cc-4372-a567-0e02b2c3d479'];
        yield 'surrounding spaces' => ['  pix@example.com  ', PixKeyType::Email, 'pix@example.com'];
    }

    #[DataProvider('identifiedKeys')]
    public function testIdentify(string $input, PixKeyType $type, string $canonical): void
    {
        $identification = PixKey::identify($input);
        self::assertTrue($identification->isIdentified());
        self::assertFalse($identification->isAmbiguous());
        self::assertNull($identification->reason());
        self::assertSame([$type], $identification->types());
        $key = $identification->key();
        self::assertNotNull($key);
        self::assertSame($type, $key->type());
        self::assertSame($canonical, $key->value());
        self::assertSame($canonical, (string) $key);

        self::assertTrue(PixKey::isValid($input));
        self::assertTrue(PixKey::isValid($input, $type));
        self::assertSame($canonical, PixKey::normalize($input));
        self::assertSame($canonical, PixKey::normalize($input, $type));
        self::assertSame($canonical, PixKey::validate($input)->value());
        self::assertSame($canonical, PixKey::validate($input, $type)->value());
        self::assertTrue(PixKey::parse($input)->equals(PixKey::parse($canonical, $type)));
        self::assertNotNull(PixKey::tryParse($input));
        // The canonical form is a fixed point.
        self::assertSame($canonical, PixKey::normalize($canonical));
        self::assertSame($canonical, PixKey::normalize($canonical, $type));
    }

    public function testAnElevenDigitNumberThatIsBothAValidCpfAndAMobileNumberIsAmbiguous(): void
    {
        $identification = PixKey::identify(self::CPF_AND_MOBILE);
        self::assertTrue($identification->isAmbiguous());
        self::assertFalse($identification->isIdentified());
        self::assertNull($identification->key());
        self::assertSame(Reason::Ambiguous, $identification->reason());
        self::assertSame([PixKeyType::Cpf, PixKeyType::Phone], $identification->types());
        self::assertSame(['11999988850', '+5511999988850'], array_map(static fn (PixKey $k): string => $k->value(), $identification->candidates()));

        self::assertFalse(PixKey::isValid(self::CPF_AND_MOBILE));
        self::assertNull(PixKey::tryParse(self::CPF_AND_MOBILE));
        self::assertSame(Reason::Ambiguous, PixKey::validate(self::CPF_AND_MOBILE)->reason());
        try {
            PixKey::parse(self::CPF_AND_MOBILE);
            self::fail('No exception.');
        } catch (AmbiguousPixKeyException $e) {
            self::assertSame(Reason::Ambiguous, $e->reason());
            self::assertSame([PixKeyType::Cpf, PixKeyType::Phone], $e->types());
            self::assertInstanceOf(InvalidPixKeyException::class, $e);
            self::assertStringNotContainsString(self::CPF_AND_MOBILE, $e->getMessage());
        }
        try {
            PixKey::normalize(self::CPF_AND_MOBILE);
            self::fail('No exception.');
        } catch (AmbiguousPixKeyException) {
            self::addToAssertionCount(1);
        }

        // The type chosen by the user resolves it.
        self::assertSame('11999988850', PixKey::normalize(self::CPF_AND_MOBILE, PixKeyType::Cpf));
        self::assertSame('+5511999988850', PixKey::normalize(self::CPF_AND_MOBILE, PixKeyType::Phone));
        // So do the unambiguous written forms.
        self::assertSame(PixKeyType::Cpf, PixKey::parse('119.999.888-50')->type());
        self::assertSame(PixKeyType::Phone, PixKey::parse('(11) 99998-8850')->type());
        self::assertSame(PixKeyType::Phone, PixKey::parse('+5511999988850')->type());
    }

    public function testElevenDigitsThatAreNeitherAreUnknown(): void
    {
        // Invalid CPF check digits and an unused area code (20).
        $identification = PixKey::identify('20999998888');
        self::assertSame([], $identification->candidates());
        self::assertSame(Reason::UnknownType, $identification->reason());
        self::assertSame(Reason::InvalidAreaCode, PixKey::validate('20999998888', PixKeyType::Phone)->reason());
        self::assertSame(Reason::InvalidCheckDigits, PixKey::validate('20999998888', PixKeyType::Cpf)->reason());
    }

    /**
     * @return iterable<string, array{string, Reason}>
     */
    public static function invalidWithoutType(): iterable
    {
        yield 'empty' => ['', Reason::Empty];
        yield 'too long' => [str_repeat('a', 257), Reason::TooLong];
        yield 'NUL' => ["pix@example.com\0", Reason::InvalidCharacter];
        yield 'zero-width space' => ["pix@exam\u{200B}ple.com", Reason::InvalidCharacter];
        yield 'nonsense' => ['not a key', Reason::UnknownType];
        yield 'CPF masked, wrong check digits' => ['123.456.789-00', Reason::InvalidCheckDigits];
        yield 'CPF repeated' => ['111.111.111-11', Reason::RepeatedDigits];
        yield 'CNPJ wrong check digits' => ['12ABC34501DE36', Reason::InvalidCheckDigits];
        yield 'CNPJ lowercase' => ['12abc34501de35', Reason::LowercaseNotAllowed];
        yield 'landline' => ['(19) 3333-4444', Reason::NotMobile];
        yield 'landline E.164' => ['+551933334444', Reason::NotMobile];
        yield 'landline digits' => ['1933334444', Reason::NotMobile];
        yield 'foreign phone' => ['+12025550100', Reason::UnsupportedCountry];
        yield 'phone without area code' => ['99999-8888', Reason::MissingAreaCode];
        yield 'e-mail too long (78)' => [str_repeat('a', 66) . '@example.com', Reason::TooLong];
        yield 'e-mail with space' => ['pix @example.com', Reason::InvalidFormat];
        yield 'e-mail with percent' => ['pix%x@example.com', Reason::InvalidFormat];
        yield 'e-mail with two @' => ['pix@@example.com', Reason::InvalidFormat];
        yield 'e-mail without local part' => ['@example.com', Reason::InvalidFormat];
        yield 'e-mail with domain starting with a hyphen' => ['pix@-example.com', Reason::InvalidFormat];
        yield 'e-mail with domain ending with a dot' => ['pix@example.com.', Reason::InvalidFormat];
        yield 'e-mail with empty domain label' => ['pix@example..com', Reason::InvalidFormat];
        yield 'e-mail with label of 64 characters' => ['pix@' . str_repeat('a', 64) . '.com', Reason::InvalidFormat];
        yield 'e-mail with underscore in the domain' => ['pix@exa_mple.com', Reason::InvalidFormat];
        yield 'e-mail with IP literal' => ['pix@[127.0.0.1]', Reason::InvalidFormat];
        yield 'e-mail with quoted local part' => ['"pix"@example.com', Reason::InvalidFormat];
        yield 'e-mail with accented letter' => ["jos\u{00E9}@example.com", Reason::InvalidCharacter];
        yield 'e-mail with IDN domain' => ["pix@a\u{00E7}\u{00E3}o.com.br", Reason::InvalidCharacter];
        yield 'e-mail with Cyrillic a' => ["p\u{0430}x@example.com", Reason::InvalidCharacter];
        yield 'EVP nil' => ['00000000-0000-0000-0000-000000000000', Reason::InvalidFormat];
        yield 'EVP max' => ['ffffffff-ffff-ffff-ffff-ffffffffffff', Reason::InvalidFormat];
        yield 'EVP version 0' => ['123e4567-e89b-02d3-a456-426655440000', Reason::InvalidFormat];
        yield 'EVP version 9' => ['123e4567-e89b-92d3-a456-426655440000', Reason::InvalidFormat];
        yield 'EVP NCS variant' => ['123e4567-e89b-12d3-7456-426655440000', Reason::InvalidFormat];
        yield 'EVP Microsoft variant' => ['123e4567-e89b-12d3-c456-426655440000', Reason::InvalidFormat];
        yield 'EVP without hyphens' => ['123e4567e89b12d3a456426655440000', Reason::UnknownType];
        yield 'EVP in braces' => ['{123e4567-e89b-12d3-a456-426655440000}', Reason::UnknownType];
        yield 'EVP URN' => ['urn:uuid:123e4567-e89b-12d3-a456-426655440000', Reason::UnknownType];
        yield 'EVP with a non-hexadecimal letter' => ['123e4567-e89b-12d3-a456-42665544000g', Reason::UnknownType];
        yield 'EVP one character short' => ['123e4567-e89b-12d3-a456-42665544000', Reason::UnknownType];
    }

    #[DataProvider('invalidWithoutType')]
    public function testInvalidWithoutType(string $input, Reason $reason): void
    {
        $identification = PixKey::identify($input);
        self::assertSame([], $identification->candidates());
        self::assertFalse($identification->isIdentified());
        self::assertNull($identification->key());
        self::assertSame($reason, $identification->reason());
        self::assertFalse(PixKey::isValid($input));
        self::assertNull(PixKey::tryParse($input));
        self::assertSame($reason, PixKey::validate($input)->reason());
        try {
            PixKey::parse($input);
            self::fail('No exception.');
        } catch (InvalidPixKeyException $e) {
            self::assertNotInstanceOf(AmbiguousPixKeyException::class, $e);
            self::assertSame($reason, $e->reason());
            self::assertInstanceOf(BrazilianDataException::class, $e);
            self::assertStringStartsWith('Invalid Pix key: ', $e->getMessage());
        }
    }

    public function testEmailLengthLimitIs77Characters(): void
    {
        $at77 = str_repeat('a', 65) . '@example.com';
        self::assertSame(77, strlen($at77));
        self::assertSame(PixKey::EMAIL_MAX_LENGTH, strlen($at77));
        self::assertTrue(PixKey::isValid($at77, PixKeyType::Email));
        self::assertSame(Reason::TooLong, PixKey::validate('a' . $at77, PixKeyType::Email)->reason());
    }

    public function testEmailFollowsTheDictExpressionEvenWhereItIsPermissive(): void
    {
        // The DICT API expression accepts a single-label domain and dots anywhere in the local
        // part; the library does not add rules of its own.
        self::assertTrue(PixKey::isValid('pix@localhost', PixKeyType::Email));
        self::assertTrue(PixKey::isValid('.pix..x.@example.com', PixKeyType::Email));
        self::assertTrue(PixKey::isValid('pix@' . str_repeat('a', 63) . '.com', PixKeyType::Email));
    }

    /**
     * @return iterable<string, array{string, PixKeyType, Reason}>
     */
    public static function invalidWithType(): iterable
    {
        yield 'e-mail as CPF' => ['pix@example.com', PixKeyType::Cpf, Reason::InvalidCharacter];
        yield 'CPF as CNPJ' => ['12345678909', PixKeyType::Cnpj, Reason::InvalidFormat];
        yield 'CNPJ as phone' => ['12345678000195', PixKeyType::Phone, Reason::InvalidFormat];
        yield 'phone as e-mail' => ['+5519999998888', PixKeyType::Email, Reason::InvalidFormat];
        yield 'CPF as EVP' => ['12345678909', PixKeyType::Evp, Reason::InvalidFormat];
        yield 'landline as phone' => ['+551933334444', PixKeyType::Phone, Reason::NotMobile];
        yield 'lowercase CNPJ' => ['12abc34501de35', PixKeyType::Cnpj, Reason::LowercaseNotAllowed];
        yield 'EVP with braces' => ['{123e4567-e89b-12d3-a456-426655440000}', PixKeyType::Evp, Reason::InvalidFormat];
        yield 'e-mail of 78 characters' => [str_repeat('a', 66) . '@example.com', PixKeyType::Email, Reason::TooLong];
    }

    #[DataProvider('invalidWithType')]
    public function testInvalidWithType(string $input, PixKeyType $type, Reason $reason): void
    {
        self::assertFalse(PixKey::isValid($input, $type));
        self::assertNull(PixKey::tryParse($input, $type));
        self::assertSame($reason, PixKey::validate($input, $type)->reason());
        try {
            PixKey::parse($input, $type);
            self::fail('No exception.');
        } catch (InvalidPixKeyException $e) {
            self::assertSame($reason, $e->reason());
        }
    }

    public function testAlphanumericCnpjIsAPixKeyUnderTheCurrentDictRules(): void
    {
        // Manual Operacional do DICT 8.5, section 1: "O CNPJ será utilizado em formato
        // alfanumérico, com 14 caracteres" (revision 8.4, 01/07/2026).
        foreach (['12ABC34501DE35', 'ABCDEFGHIJKL80', '0A1B2C3D4E5F23', '12345678000A08'] as $cnpj) {
            $key = PixKey::parse($cnpj);
            self::assertSame(PixKeyType::Cnpj, $key->type());
            self::assertSame($cnpj, $key->value());
        }
        // A CNPJ refused by the Receita Federal rules is not a Pix key either.
        self::assertFalse(PixKey::isValid('12ABC34501DE36', PixKeyType::Cnpj));
    }

    public function testDictValueNamesOfTheTypes(): void
    {
        self::assertSame(['CPF', 'CNPJ', 'PHONE', 'EMAIL', 'EVP'], array_map(static fn (PixKeyType $t): string => $t->value, PixKeyType::cases()));
    }
}
