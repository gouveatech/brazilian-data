<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\BrazilianData;

/**
 * Why a value was refused. The string values are stable codes: store or compare them freely.
 * Messages are generic and never contain the value that was checked.
 */
enum Reason: string
{
    /** Nothing left after the surrounding spaces were removed. */
    case Empty = 'empty';
    /** Longer than any accepted form of the value. */
    case TooLong = 'too_long';
    /** A byte outside printable ASCII (control character, NUL, invisible or non-ASCII character) or a character the format does not use. */
    case InvalidCharacter = 'invalid_character';
    /** The characters are allowed, but they do not form one of the documented formats. */
    case InvalidFormat = 'invalid_format';
    /** A CNPJ with lowercase letters, when lowercase was not explicitly accepted. */
    case LowercaseNotAllowed = 'lowercase_not_allowed';
    /** The check digits do not match the rest of the number. */
    case InvalidCheckDigits = 'invalid_check_digits';
    /** A placeholder made of one repeated digit (such as 111.111.111-11), which the check digit algorithm accepts. */
    case RepeatedDigits = 'repeated_digits';
    /** A phone number without an area code (DDD). The library never guesses it. */
    case MissingAreaCode = 'missing_area_code';
    /** A two-digit area code that is not one of the 67 codes in use. */
    case InvalidAreaCode = 'invalid_area_code';
    /** The subscriber number does not start with a digit assigned to landlines or mobile phones. */
    case InvalidSubscriberNumber = 'invalid_subscriber_number';
    /** A national prefix, carrier code, international prefix, non-geographic number (0800, 0300...) or service number. */
    case UnsupportedNumber = 'unsupported_number';
    /** An international number whose country code is not +55. */
    case UnsupportedCountry = 'unsupported_country';
    /** A valid landline where a mobile number is required (Pix phone keys). */
    case NotMobile = 'not_mobile';
    /** The value is a valid key of more than one Pix key type. */
    case Ambiguous = 'ambiguous';
    /** The value does not look like any Pix key type. */
    case UnknownType = 'unknown_type';

    public function kind(): ErrorKind
    {
        return match ($this) {
            self::Empty, self::TooLong, self::InvalidCharacter, self::LowercaseNotAllowed => ErrorKind::Normalization,
            self::UnsupportedNumber, self::UnsupportedCountry, self::UnknownType => ErrorKind::Unsupported,
            self::Ambiguous => ErrorKind::Ambiguous,
            default => ErrorKind::Invalid,
        };
    }

    public function message(): string
    {
        return match ($this) {
            self::Empty => 'The value is empty.',
            self::TooLong => 'The value is too long.',
            self::InvalidCharacter => 'The value contains a character that is not allowed.',
            self::InvalidFormat => 'The value is not in an accepted format.',
            self::LowercaseNotAllowed => 'The value contains lowercase letters; uppercase them explicitly first.',
            self::InvalidCheckDigits => 'The check digits are not valid.',
            self::RepeatedDigits => 'The value is a sequence of one repeated digit.',
            self::MissingAreaCode => 'The phone number has no area code.',
            self::InvalidAreaCode => 'The area code is not in use.',
            self::InvalidSubscriberNumber => 'The subscriber number is not a landline or mobile number.',
            self::UnsupportedNumber => 'This kind of phone number is not supported.',
            self::UnsupportedCountry => 'Only Brazilian numbers (+55) are supported.',
            self::NotMobile => 'A mobile phone number is required.',
            self::Ambiguous => 'The value matches more than one Pix key type.',
            self::UnknownType => 'The value is not a Pix key of any supported type.',
        };
    }
}
