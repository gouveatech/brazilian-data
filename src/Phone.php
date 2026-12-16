<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\BrazilianData;

use GouveaTech\BrazilianData\Exception\InvalidPhoneException;
use GouveaTech\BrazilianData\Internal\AreaCodes;
use GouveaTech\BrazilianData\Internal\Input;

/**
 * Brazilian landline and mobile numbers with area code, following Anatel's numbering rules.
 *
 * Accepted input: an optional "+55" (optionally followed by one space), the two-digit area code
 * (optionally in parentheses, as "(19)"), and the subscriber number. Single spaces or hyphens may
 * separate groups of digits. Examples: "19 3333-4444", "(19) 99999-8888", "19999998888",
 * "+55 19 99999-8888", "+5519999998888". Optional spaces around the input are removed.
 *
 * Refused, never guessed: numbers without an area code, the national prefix "0", carrier
 * selection codes, the international prefix "00", "55" without "+", other country codes,
 * extensions, letters, dots, non-geographic numbers (0800, 0300, 0500, 0900...) and service
 * numbers (190, 192...).
 *
 * Validation is structural: a valid number may not be in service, and the library knows nothing
 * about WhatsApp or any other application.
 *
 * Immutable value object; static methods never keep state.
 */
final class Phone implements \Stringable
{
    /** Inputs longer than this are refused as too long before any format is tried. */
    private const MAX_LENGTH = 40;

    private function __construct(
        private readonly string $areaCode,
        private readonly string $number,
        private readonly PhoneType $type,
    ) {
    }

    /**
     * Checks the input without throwing; on success the result holds the E.164 form.
     */
    public static function validate(#[\SensitiveParameter] string $input): ValidationResult
    {
        $phone = self::check($input);

        return $phone instanceof Reason ? ValidationResult::invalid($phone) : ValidationResult::valid($phone->e164());
    }

    public static function isValid(#[\SensitiveParameter] string $input): bool
    {
        return self::check($input) instanceof self;
    }

    /**
     * @throws InvalidPhoneException
     */
    public static function parse(#[\SensitiveParameter] string $input): self
    {
        $phone = self::check($input);
        if ($phone instanceof Reason) {
            throw new InvalidPhoneException($phone);
        }

        return $phone;
    }

    public static function tryParse(#[\SensitiveParameter] string $input): ?self
    {
        $phone = self::check($input);

        return $phone instanceof Reason ? null : $phone;
    }

    /**
     * The canonical form: E.164 ("+5519999998888").
     *
     * @throws InvalidPhoneException
     */
    public static function normalize(#[\SensitiveParameter] string $input): string
    {
        return self::parse($input)->e164();
    }

    /**
     * The national presentation form: "(19) 3333-4444" or "(19) 99999-8888".
     *
     * @throws InvalidPhoneException
     */
    public static function format(#[\SensitiveParameter] string $input): string
    {
        return self::parse($input)->formatted();
    }

    /**
     * True when the two digits are one of the 67 area codes in use.
     */
    public static function isValidAreaCode(string $areaCode): bool
    {
        return AreaCodes::contains($areaCode);
    }

    /**
     * The 67 area codes in use, in ascending order.
     *
     * @return list<string>
     */
    public static function areaCodes(): array
    {
        return AreaCodes::all();
    }

    public function countryCode(): string
    {
        return '55';
    }

    public function areaCode(): string
    {
        return $this->areaCode;
    }

    /**
     * The subscriber number: 8 digits (landline) or 9 digits (mobile).
     */
    public function number(): string
    {
        return $this->number;
    }

    public function type(): PhoneType
    {
        return $this->type;
    }

    public function isMobile(): bool
    {
        return $this->type === PhoneType::Mobile;
    }

    /**
     * "+5519999998888".
     */
    public function e164(): string
    {
        return '+55' . $this->areaCode . $this->number;
    }

    /**
     * Area code and number, digits only: "19999998888".
     */
    public function national(): string
    {
        return $this->areaCode . $this->number;
    }

    /**
     * "(19) 3333-4444" or "(19) 99999-8888".
     */
    public function formatted(): string
    {
        return '(' . $this->areaCode . ') ' . $this->groups();
    }

    /**
     * "+55 19 3333-4444" or "+55 19 99999-8888".
     */
    public function formattedInternational(): string
    {
        return '+55 ' . $this->areaCode . ' ' . $this->groups();
    }

    public function equals(self $other): bool
    {
        return $this->e164() === $other->e164();
    }

    /**
     * The E.164 form.
     */
    public function __toString(): string
    {
        return $this->e164();
    }

    private function groups(): string
    {
        return substr($this->number, 0, -4) . '-' . substr($this->number, -4);
    }

    private static function check(string $input): self|Reason
    {
        $value = Input::clean($input, self::MAX_LENGTH);
        if ($value instanceof Reason) {
            return $value;
        }
        if (preg_match('/\A[0-9 ()+\-]+\z/', $value) !== 1) {
            return Reason::InvalidCharacter;
        }
        $digits = str_replace([' ', '(', ')', '+', '-'], '', $value);
        if ($digits === '') {
            return Reason::InvalidFormat;
        }
        $international = $value[0] === '+';
        if ($international && !str_starts_with($digits, '55')) {
            return preg_match('/\A\+[1-9][0-9 \-]*\z/', $value) === 1 ? Reason::UnsupportedCountry : Reason::InvalidFormat;
        }
        if (!$international && $digits[0] === '0') {
            // National prefix, carrier selection code, international prefix "00" or a
            // non-geographic number (0800, 0300, 0500, 0900...).
            return Reason::UnsupportedNumber;
        }
        if (!$international && strlen($digits) <= 4 && $digits[0] === '1') {
            // Service numbers (190, 192, 193...).
            return Reason::UnsupportedNumber;
        }
        $grammar = '/\A(?:\+55 ?)?(?:\(\d{2}\) ?|\d{2}[ \-]?)\d+(?:[ \-]\d+)*\z/';
        if (preg_match($grammar, $value) !== 1) {
            return Reason::InvalidFormat;
        }
        $national = $international ? substr($digits, 2) : $digits;
        if ($national !== '' && $national[0] === '0') {
            return Reason::UnsupportedNumber;
        }
        $length = strlen($national);
        if ($length === 8 || $length === 9) {
            return Reason::MissingAreaCode;
        }
        if ($length !== 10 && $length !== 11) {
            return Reason::InvalidFormat;
        }
        $areaCode = substr($national, 0, 2);
        if (!AreaCodes::contains($areaCode)) {
            return Reason::InvalidAreaCode;
        }
        $number = substr($national, 2);
        $first = $number[0];
        if ($length === 10 && $first >= '2' && $first <= '5') {
            return new self($areaCode, $number, PhoneType::Landline);
        }
        if ($length === 11 && ($first === '8' || $first === '9')) {
            return new self($areaCode, $number, PhoneType::Mobile);
        }

        return Reason::InvalidSubscriberNumber;
    }
}
