<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\BrazilianData;

use GouveaTech\BrazilianData\Exception\AmbiguousPixKeyException;
use GouveaTech\BrazilianData\Exception\InvalidPixKeyException;
use GouveaTech\BrazilianData\Internal\Input;

/**
 * Structural identification and validation of Pix keys, in the format the Banco Central's DICT
 * stores them (Manual Operacional do DICT, version 8.5, section 1):
 *
 * - CPF: 11 digits, without dots or hyphen; the check digits are validated.
 * - CNPJ: 14 alphanumeric characters (numeric or alphanumeric CNPJ), without dots, slash or
 *   hyphen; the check digits are validated. Lowercase letters are refused.
 * - Phone: a Brazilian mobile number in E.164 ("+5519999998888"). Landlines are refused.
 * - E-mail: at most 77 characters, lowercase, matching the regular expression of the DICT API
 *   specification. ASCII uppercase letters are lowercased.
 * - EVP (random key): a UUID in the 8-4-4-4-12 form with the RFC 4122 variant and a version
 *   from 1 to 8. Uppercase hexadecimal digits are lowercased.
 *
 * Identification without a type never picks one silently: an input that is a valid key of more
 * than one type is reported as ambiguous. The library never queries the DICT, so it cannot say
 * whether a key is registered, who owns it or whether it can receive payments.
 *
 * Immutable value object; static methods never keep state.
 */
final class PixKey implements \Stringable
{
    /** Maximum length of an e-mail key, from the DICT. */
    public const EMAIL_MAX_LENGTH = 77;

    /** The e-mail regular expression of the DICT API specification, anchored. */
    private const EMAIL_PATTERN = "/\\A[a-z0-9.!#$&'*+\\/=?^_`{|}~-]+@[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)*\\z/";

    private const EVP_PATTERN = '/\A[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/';

    private const ORDER = [PixKeyType::Cpf, PixKeyType::Cnpj, PixKeyType::Phone, PixKeyType::Email, PixKeyType::Evp];

    private function __construct(
        private readonly PixKeyType $type,
        private readonly string $value,
    ) {
    }

    /**
     * Every type the input is a valid key of. Never throws.
     */
    public static function identify(#[\SensitiveParameter] string $input): PixKeyIdentification
    {
        $clean = Input::clean($input, Input::MAX_BYTES);
        if ($clean instanceof Reason) {
            return PixKeyIdentification::of([], $clean);
        }
        $shapes = self::shapes($clean);
        $candidates = [];
        $reason = Reason::UnknownType;
        foreach (self::ORDER as $type) {
            if (!in_array($type, $shapes, true)) {
                continue;
            }
            $key = self::check($type, $clean);
            if ($key instanceof self) {
                $candidates[] = $key;
            } elseif (count($shapes) === 1) {
                $reason = $key;
            }
        }

        return PixKeyIdentification::of($candidates, $reason);
    }

    /**
     * Without a type, the input must be a valid key of exactly one type. With a type, the input
     * is checked as that type only.
     */
    public static function validate(#[\SensitiveParameter] string $input, ?PixKeyType $type = null): ValidationResult
    {
        $key = self::resolve($input, $type);

        return $key instanceof self ? ValidationResult::valid($key->value) : ValidationResult::invalid($key);
    }

    public static function isValid(#[\SensitiveParameter] string $input, ?PixKeyType $type = null): bool
    {
        return self::resolve($input, $type) instanceof self;
    }

    /**
     * @throws AmbiguousPixKeyException when no type is given and the input is a valid key of more than one type
     * @throws InvalidPixKeyException   when the input is not a valid key (of the given type)
     */
    public static function parse(#[\SensitiveParameter] string $input, ?PixKeyType $type = null): self
    {
        if ($type === null) {
            $identification = self::identify($input);
            $key = $identification->key();
            if ($key !== null) {
                return $key;
            }
            if ($identification->isAmbiguous()) {
                throw new AmbiguousPixKeyException($identification->types());
            }

            throw new InvalidPixKeyException($identification->reason() ?? Reason::UnknownType);
        }
        $key = self::check($type, $input);
        if ($key instanceof Reason) {
            throw new InvalidPixKeyException($key);
        }

        return $key;
    }

    public static function tryParse(#[\SensitiveParameter] string $input, ?PixKeyType $type = null): ?self
    {
        $key = self::resolve($input, $type);

        return $key instanceof self ? $key : null;
    }

    /**
     * The key in the DICT format.
     *
     * @throws AmbiguousPixKeyException
     * @throws InvalidPixKeyException
     */
    public static function normalize(#[\SensitiveParameter] string $input, ?PixKeyType $type = null): string
    {
        return self::parse($input, $type)->value;
    }

    public function type(): PixKeyType
    {
        return $this->type;
    }

    /**
     * The key in the DICT format.
     */
    public function value(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->type === $other->type && $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }

    private static function resolve(string $input, ?PixKeyType $type): self|Reason
    {
        if ($type !== null) {
            return self::check($type, $input);
        }
        $identification = self::identify($input);

        return $identification->key() ?? $identification->reason() ?? Reason::UnknownType;
    }

    private static function check(PixKeyType $type, string $input): self|Reason
    {
        return match ($type) {
            PixKeyType::Cpf => self::fromResult($type, Cpf::validate($input)),
            PixKeyType::Cnpj => self::fromResult($type, Cnpj::validate($input)),
            PixKeyType::Phone => self::phone($input),
            PixKeyType::Email => self::email($input),
            PixKeyType::Evp => self::evp($input),
        };
    }

    private static function fromResult(PixKeyType $type, ValidationResult $result): self|Reason
    {
        $value = $result->value();

        return $value === null ? ($result->reason() ?? Reason::InvalidFormat) : new self($type, $value);
    }

    private static function phone(string $input): self|Reason
    {
        $phone = Phone::tryParse($input);
        if ($phone === null) {
            return Phone::validate($input)->reason() ?? Reason::InvalidFormat;
        }
        if (!$phone->isMobile()) {
            return Reason::NotMobile;
        }

        return new self(PixKeyType::Phone, $phone->e164());
    }

    private static function email(string $input): self|Reason
    {
        $value = Input::clean($input, self::EMAIL_MAX_LENGTH);
        if ($value instanceof Reason) {
            return $value;
        }
        $value = Input::lower($value);
        if (preg_match(self::EMAIL_PATTERN, $value) !== 1) {
            return Reason::InvalidFormat;
        }

        return new self(PixKeyType::Email, $value);
    }

    private static function evp(string $input): self|Reason
    {
        $value = Input::clean($input, 64);
        if ($value instanceof Reason) {
            return $value;
        }
        $value = Input::lower($value);
        if (preg_match(self::EVP_PATTERN, $value) !== 1) {
            return Reason::InvalidFormat;
        }

        return new self(PixKeyType::Evp, $value);
    }

    /**
     * The types whose written form the input resembles. Only these are tried by identify().
     *
     * @return list<PixKeyType>
     */
    private static function shapes(string $value): array
    {
        return match (true) {
            str_contains($value, '@') => [PixKeyType::Email],
            str_starts_with($value, '+') => [PixKeyType::Phone],
            preg_match('/\A[0-9A-Fa-f]{8}-[0-9A-Fa-f]{4}-[0-9A-Fa-f]{4}-[0-9A-Fa-f]{4}-[0-9A-Fa-f]{12}\z/', $value) === 1 => [PixKeyType::Evp],
            preg_match('/\A\d{11}\z/', $value) === 1 => [PixKeyType::Cpf, PixKeyType::Phone],
            preg_match('/\A\d{3}\.\d{3}\.\d{3}-\d{2}\z/', $value) === 1 => [PixKeyType::Cpf],
            preg_match('~\A(?:[0-9A-Za-z]{12}[0-9]{2}|[0-9A-Za-z]{2}\.[0-9A-Za-z]{3}\.[0-9A-Za-z]{3}/[0-9A-Za-z]{4}-[0-9]{2})\z~', $value) === 1 => [PixKeyType::Cnpj],
            preg_match('/\A[0-9 ()\-]+\z/', $value) === 1 => [PixKeyType::Phone],
            default => [],
        };
    }
}
