<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\BrazilianData\Tests;

use GouveaTech\BrazilianData\Exception\BrazilianDataException;
use GouveaTech\BrazilianData\Exception\InvalidPhoneException;
use GouveaTech\BrazilianData\Phone;
use GouveaTech\BrazilianData\PhoneType;
use GouveaTech\BrazilianData\Reason;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Numbers are synthetic and only structurally valid.
 */
final class PhoneTest extends TestCase
{
    /** Anatel, Plano Geral de Códigos Nacionais (open data, 2026-12-14): 67 codes in use. */
    private const AREA_CODES = [
        '11', '12', '13', '14', '15', '16', '17', '18', '19', '21', '22', '24', '27', '28',
        '31', '32', '33', '34', '35', '37', '38', '41', '42', '43', '44', '45', '46', '47', '48', '49',
        '51', '53', '54', '55', '61', '62', '63', '64', '65', '66', '67', '68', '69',
        '71', '73', '74', '75', '77', '79', '81', '82', '83', '84', '85', '86', '87', '88', '89',
        '91', '92', '93', '94', '95', '96', '97', '98', '99',
    ];

    public function testAreaCodeList(): void
    {
        self::assertCount(67, Phone::areaCodes());
        self::assertSame(self::AREA_CODES, Phone::areaCodes());
        for ($code = 0; $code <= 99; $code++) {
            $ddd = str_pad((string) $code, 2, '0', STR_PAD_LEFT);
            self::assertSame(in_array($ddd, self::AREA_CODES, true), Phone::isValidAreaCode($ddd), $ddd);
        }
        self::assertFalse(Phone::isValidAreaCode('1'));
        self::assertFalse(Phone::isValidAreaCode('119'));
    }

    public function testEveryAreaCodeWithLandlineAndMobile(): void
    {
        foreach (self::AREA_CODES as $ddd) {
            self::assertSame(PhoneType::Landline, Phone::parse($ddd . '33334444')->type());
            self::assertSame(PhoneType::Mobile, Phone::parse($ddd . '999998888')->type());
            self::assertSame('+55' . $ddd . '999998888', Phone::normalize('(' . $ddd . ') 99999-8888'));
        }
    }

    public function testUnusedAreaCodes(): void
    {
        for ($code = 10; $code <= 99; $code++) {
            $ddd = (string) $code;
            if (!in_array($ddd, self::AREA_CODES, true)) {
                self::assertSame(Reason::InvalidAreaCode, Phone::validate($ddd . '999998888')->reason(), $ddd);
                self::assertSame(Reason::InvalidAreaCode, Phone::validate('+55' . $ddd . '33334444')->reason(), $ddd);
            }
        }
    }

    /**
     * @return iterable<string, array{string, string, string, PhoneType}>
     */
    public static function validPhones(): iterable
    {
        yield 'landline digits' => ['1933334444', '+551933334444', '(19) 3333-4444', PhoneType::Landline];
        yield 'landline presentation' => ['(19) 3333-4444', '+551933334444', '(19) 3333-4444', PhoneType::Landline];
        yield 'landline parentheses no space' => ['(19)3333-4444', '+551933334444', '(19) 3333-4444', PhoneType::Landline];
        yield 'landline spaces' => ['19 3333 4444', '+551933334444', '(19) 3333-4444', PhoneType::Landline];
        yield 'landline hyphens' => ['19-3333-4444', '+551933334444', '(19) 3333-4444', PhoneType::Landline];
        yield 'landline starting with 2' => ['2122223333', '+552122223333', '(21) 2222-3333', PhoneType::Landline];
        yield 'landline starting with 4' => ['4140041234', '+554140041234', '(41) 4004-1234', PhoneType::Landline];
        yield 'landline starting with 5' => ['5155556666', '+555155556666', '(51) 5555-6666', PhoneType::Landline];
        yield 'mobile digits' => ['19999998888', '+5519999998888', '(19) 99999-8888', PhoneType::Mobile];
        yield 'mobile presentation' => ['(19) 99999-8888', '+5519999998888', '(19) 99999-8888', PhoneType::Mobile];
        yield 'mobile with a space after the 9' => ['19 9 9999-8888', '+5519999998888', '(19) 99999-8888', PhoneType::Mobile];
        yield 'mobile starting with 8' => ['11 89999-8888', '+5511899998888', '(11) 89999-8888', PhoneType::Mobile];
        yield 'E.164 mobile' => ['+5519999998888', '+5519999998888', '(19) 99999-8888', PhoneType::Mobile];
        yield 'E.164 landline' => ['+551933334444', '+551933334444', '(19) 3333-4444', PhoneType::Landline];
        yield 'international with spaces' => ['+55 19 99999-8888', '+5519999998888', '(19) 99999-8888', PhoneType::Mobile];
        yield 'international with parentheses' => ['+55 (19) 99999-8888', '+5519999998888', '(19) 99999-8888', PhoneType::Mobile];
        yield 'international, no space before the area code' => ['+55(19)3333-4444', '+551933334444', '(19) 3333-4444', PhoneType::Landline];
        yield 'surrounding spaces' => ['  (11) 98888-7777 ', '+5511988887777', '(11) 98888-7777', PhoneType::Mobile];
    }

    #[DataProvider('validPhones')]
    public function testValid(string $input, string $e164, string $formatted, PhoneType $type): void
    {
        self::assertTrue(Phone::isValid($input));
        self::assertSame($e164, Phone::normalize($input));
        self::assertSame($formatted, Phone::format($input));
        self::assertSame($e164, Phone::validate($input)->value());
        $phone = Phone::parse($input);
        self::assertSame($type, $phone->type());
        self::assertSame($type === PhoneType::Mobile, $phone->isMobile());
        self::assertSame('55', $phone->countryCode());
        self::assertSame(substr($e164, 3, 2), $phone->areaCode());
        self::assertSame(substr($e164, 5), $phone->number());
        self::assertSame(substr($e164, 3), $phone->national());
        self::assertSame($e164, $phone->e164());
        self::assertSame($e164, (string) $phone);
        self::assertSame($formatted, $phone->formatted());
        self::assertSame('+55 ' . $phone->areaCode() . ' ' . substr($formatted, 5), $phone->formattedInternational());
        self::assertTrue($phone->equals(Phone::parse($e164)));
        self::assertNotNull(Phone::tryParse($input));
        // Round trips: presentation and E.164 parse back to the same number.
        self::assertSame($e164, Phone::normalize($formatted));
        self::assertSame($e164, Phone::normalize($phone->formattedInternational()));
        self::assertSame($formatted, Phone::format($e164));
    }

    /**
     * @return iterable<string, array{string, Reason}>
     */
    public static function invalidPhones(): iterable
    {
        yield 'empty' => ['', Reason::Empty];
        yield 'landline without area code' => ['3333-4444', Reason::MissingAreaCode];
        yield 'mobile without area code' => ['99999-8888', Reason::MissingAreaCode];
        yield 'mobile without area code, digits' => ['999998888', Reason::MissingAreaCode];
        yield '+55 without area code' => ['+55 99999-8888', Reason::MissingAreaCode];
        yield 'unused area code 20' => ['20 3333-4444', Reason::InvalidAreaCode];
        yield 'unused area code 23' => ['(23) 99999-8888', Reason::InvalidAreaCode];
        yield 'unused area code 10' => ['1099999888', Reason::InvalidAreaCode];
        yield 'landline starting with 1' => ['19 1333-4444', Reason::InvalidSubscriberNumber];
        yield 'landline starting with 0' => ['19 0333-4444', Reason::InvalidSubscriberNumber];
        yield '8-digit number starting with 6 (SCM, not supported)' => ['19 6333-4444', Reason::InvalidSubscriberNumber];
        yield 'old 8-digit mobile' => ['19 9999-8888', Reason::InvalidSubscriberNumber];
        yield '8-digit number starting with 7' => ['19 7999-8888', Reason::InvalidSubscriberNumber];
        yield '9-digit number starting with 7' => ['19 79999-8888', Reason::InvalidSubscriberNumber];
        yield '9-digit number starting with 6' => ['19 69999-8888', Reason::InvalidSubscriberNumber];
        yield '9-digit number starting with 3' => ['19 39999-8888', Reason::InvalidSubscriberNumber];
        yield 'satellite 700' => ['19 70012-3456', Reason::InvalidSubscriberNumber];
        yield 'too many digits' => ['19 999998-8888', Reason::InvalidFormat];
        yield 'too few digits' => ['19 33-444', Reason::InvalidFormat];
        yield '9 digits are read as a mobile number without area code' => ['19 3333-444', Reason::MissingAreaCode];
        yield 'national prefix 0' => ['019 3333-4444', Reason::UnsupportedNumber];
        yield 'national prefix 0 with parentheses' => ['(019) 99999-8888', Reason::UnsupportedNumber];
        yield 'carrier selection code' => ['0 21 19 99999-8888', Reason::UnsupportedNumber];
        yield 'carrier selection code, digits' => ['02119999998888', Reason::UnsupportedNumber];
        yield 'international prefix 00' => ['00 55 19 99999-8888', Reason::UnsupportedNumber];
        yield '0800' => ['0800 123 4567', Reason::UnsupportedNumber];
        yield '0300' => ['0300 123 4567', Reason::UnsupportedNumber];
        yield '0500' => ['0500-123-4567', Reason::UnsupportedNumber];
        yield '0900' => ['09001234567', Reason::UnsupportedNumber];
        yield '+55 0800' => ['+55 0800 123 4567', Reason::UnsupportedNumber];
        yield 'emergency 190' => ['190', Reason::UnsupportedNumber];
        yield 'service 192' => ['192', Reason::UnsupportedNumber];
        yield 'service 1052' => ['1052', Reason::UnsupportedNumber];
        yield '55 without +' => ['5519999998888', Reason::InvalidFormat];
        yield 'other country' => ['+1 202 555 0100', Reason::UnsupportedCountry];
        yield 'other country, compact' => ['+351912345678', Reason::UnsupportedCountry];
        yield 'plus in the middle' => ['19+999998888', Reason::InvalidFormat];
        yield 'two plus signs' => ['++5519999998888', Reason::InvalidFormat];
        yield 'plus zero' => ['+0 19 99999-8888', Reason::InvalidFormat];
        yield 'plus only' => ['+', Reason::InvalidFormat];
        yield 'separators only' => ['( ) -', Reason::InvalidFormat];
        yield 'double space' => ['19  99999-8888', Reason::InvalidFormat];
        yield 'double hyphen' => ['19 99999--8888', Reason::InvalidFormat];
        yield 'trailing hyphen' => ['19 99999-8888-', Reason::InvalidFormat];
        yield 'parentheses around three digits' => ['(199) 9999-8888', Reason::InvalidFormat];
        yield 'unbalanced parenthesis' => ['(19 99999-8888', Reason::InvalidFormat];
        yield 'parentheses in the middle' => ['19 (99999) 8888', Reason::InvalidFormat];
        yield 'dots' => ['19.99999.8888', Reason::InvalidCharacter];
        yield 'slash' => ['19/99999-8888', Reason::InvalidCharacter];
        yield 'extension, Portuguese' => ['(19) 3333-4444 ramal 21', Reason::InvalidCharacter];
        yield 'extension, x' => ['(19) 3333-4444 x21', Reason::InvalidCharacter];
        yield 'extension, ;ext=' => ['+551933334444;ext=21', Reason::InvalidCharacter];
        yield 'extension, #' => ['1933334444#21', Reason::InvalidCharacter];
        yield 'letters (vanity number)' => ['19 3333-CASA', Reason::InvalidCharacter];
        yield 'tel: URI' => ['tel:+5519999998888', Reason::InvalidCharacter];
        yield '31 digits' => [str_repeat('9', 31), Reason::InvalidFormat];
        yield 'too long' => [str_repeat('9', 41), Reason::TooLong];
        yield 'non-breaking space' => ["19\u{00A0}99999-8888", Reason::InvalidCharacter];
        yield 'en dash' => ["19 99999\u{2013}8888", Reason::InvalidCharacter];
        yield 'full-width plus' => ["\u{FF0B}5519999998888", Reason::InvalidCharacter];
        yield 'tab' => ["19\t99999-8888", Reason::InvalidCharacter];
        yield 'NUL' => ["19999998888\0", Reason::InvalidCharacter];
    }

    #[DataProvider('invalidPhones')]
    public function testInvalid(string $input, Reason $reason): void
    {
        self::assertFalse(Phone::isValid($input));
        self::assertNull(Phone::tryParse($input));
        self::assertSame($reason, Phone::validate($input)->reason());
        try {
            Phone::parse($input);
            self::fail('No exception.');
        } catch (InvalidPhoneException $e) {
            self::assertSame($reason, $e->reason());
            self::assertInstanceOf(BrazilianDataException::class, $e);
            self::assertStringStartsWith('Invalid phone number: ', $e->getMessage());
        }
    }

    public function testFormatAndNormalizeThrow(): void
    {
        $this->expectException(InvalidPhoneException::class);
        Phone::format('3333-4444');
    }
}
