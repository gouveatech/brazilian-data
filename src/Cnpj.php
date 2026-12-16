<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\BrazilianData;

use GouveaTech\BrazilianData\Exception\InvalidCnpjException;
use GouveaTech\BrazilianData\Internal\Input;
use GouveaTech\BrazilianData\Internal\Modulo11;

/**
 * CNPJ (Cadastro Nacional da Pessoa Jurídica), numeric and alphanumeric, in one component.
 *
 * 14 positions: 12 alphanumeric characters (digits 0-9 and uppercase letters A-Z: the root,
 * positions 1-8, and the order number, positions 9-12) followed by 2 numeric check digits. Each
 * character is worth its ASCII code minus 48 and the check digits use module 11 with weights
 * 2 to 9, as published by the Receita Federal (IN RFB 2.229/2024, in force since July 2026).
 * A numeric CNPJ is the special case without letters, so every existing CNPJ keeps validating.
 *
 * Accepted input: 14 characters ("12ABC34501DE35") or the full mask ("12.ABC.345/01DE-35"),
 * with optional spaces around it. Lowercase letters are refused unless $acceptLowercase is
 * true, in which case ASCII "a".."z" are explicitly uppercased. A valid CNPJ is only
 * mathematically valid: it may not be registered, active or regular.
 *
 * Immutable value object; static methods never keep state.
 */
final class Cnpj implements \Stringable
{
    /** Inputs longer than this are refused as too long before any format is tried. */
    private const MAX_LENGTH = 32;

    private function __construct(private readonly string $characters)
    {
    }

    /**
     * Checks the input without throwing; on success the result holds the 14 characters.
     */
    public static function validate(#[\SensitiveParameter] string $input, bool $acceptLowercase = false): ValidationResult
    {
        $value = self::check($input, $acceptLowercase);

        return $value instanceof Reason ? ValidationResult::invalid($value) : ValidationResult::valid($value);
    }

    public static function isValid(#[\SensitiveParameter] string $input, bool $acceptLowercase = false): bool
    {
        return is_string(self::check($input, $acceptLowercase));
    }

    /**
     * @throws InvalidCnpjException
     */
    public static function parse(#[\SensitiveParameter] string $input, bool $acceptLowercase = false): self
    {
        $value = self::check($input, $acceptLowercase);
        if ($value instanceof Reason) {
            throw new InvalidCnpjException($value);
        }

        return new self($value);
    }

    public static function tryParse(#[\SensitiveParameter] string $input, bool $acceptLowercase = false): ?self
    {
        $value = self::check($input, $acceptLowercase);

        return $value instanceof Reason ? null : new self($value);
    }

    /**
     * The canonical form: 14 characters, uppercase, leading zeros kept.
     *
     * @throws InvalidCnpjException
     */
    public static function normalize(#[\SensitiveParameter] string $input, bool $acceptLowercase = false): string
    {
        return self::parse($input, $acceptLowercase)->characters;
    }

    /**
     * The presentation form: 00.000.000/0000-00 (the same mask for alphanumeric CNPJs).
     *
     * @throws InvalidCnpjException
     */
    public static function format(#[\SensitiveParameter] string $input, bool $acceptLowercase = false): string
    {
        return self::parse($input, $acceptLowercase)->formatted();
    }

    /**
     * The 14 characters.
     */
    public function value(): string
    {
        return $this->characters;
    }

    public function formatted(): string
    {
        return substr($this->characters, 0, 2) . '.' . substr($this->characters, 2, 3) . '.'
            . substr($this->characters, 5, 3) . '/' . substr($this->characters, 8, 4) . '-'
            . substr($this->characters, 12, 2);
    }

    /**
     * True when any of the first 12 positions is a letter.
     */
    public function isAlphanumeric(): bool
    {
        return strspn($this->characters, '0123456789') !== 14;
    }

    /**
     * Positions 1-8: the same for the head office and every branch of the entity.
     */
    public function root(): string
    {
        return substr($this->characters, 0, 8);
    }

    /**
     * Positions 9-12: the establishment's order number. "0001" is not a permanent mark of the
     * head office (Receita Federal, CNPJ alfanumérico FAQ, question 25).
     */
    public function order(): string
    {
        return substr($this->characters, 8, 4);
    }

    /**
     * Positions 13-14.
     */
    public function checkDigits(): string
    {
        return substr($this->characters, 12, 2);
    }

    public function equals(self $other): bool
    {
        return $this->characters === $other->characters;
    }

    public function __toString(): string
    {
        return $this->characters;
    }

    private static function check(string $input, bool $acceptLowercase): string|Reason
    {
        $value = Input::clean($input, self::MAX_LENGTH);
        if ($value instanceof Reason) {
            return $value;
        }
        $upper = Input::upper($value);
        if (!self::matches($upper)) {
            return preg_match('/\A[0-9A-Za-z.\/\- ]+\z/', $value) === 1 ? Reason::InvalidFormat : Reason::InvalidCharacter;
        }
        if ($upper !== $value && !$acceptLowercase) {
            return Reason::LowercaseNotAllowed;
        }
        $characters = str_replace(['.', '/', '-'], '', $upper);
        if (Input::isRepeated($characters)) {
            return Reason::RepeatedDigits;
        }
        if (Modulo11::digits(substr($characters, 0, 12), 9) !== substr($characters, 12)) {
            return Reason::InvalidCheckDigits;
        }

        return $characters;
    }

    private static function matches(string $upper): bool
    {
        return preg_match('~\A(?:[0-9A-Z]{12}[0-9]{2}|[0-9A-Z]{2}\.[0-9A-Z]{3}\.[0-9A-Z]{3}/[0-9A-Z]{4}-[0-9]{2})\z~', $upper) === 1;
    }
}
