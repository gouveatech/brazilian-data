<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\BrazilianData;

use GouveaTech\BrazilianData\Exception\InvalidCpfException;
use GouveaTech\BrazilianData\Internal\Input;
use GouveaTech\BrazilianData\Internal\Modulo11;

/**
 * CPF (Cadastro de Pessoas Físicas): structure and check digits.
 *
 * Accepted input: 11 digits ("12345678909") or the full mask ("123.456.789-09"), with optional
 * spaces around it. Nothing else is removed. A valid CPF is only mathematically valid: it may
 * not be registered at the Receita Federal, and its registration may not be regular.
 *
 * Immutable value object; static methods never keep state.
 */
final class Cpf implements \Stringable
{
    /** Inputs longer than this are refused as too long before any format is tried. */
    private const MAX_LENGTH = 32;

    private function __construct(private readonly string $digits)
    {
    }

    /**
     * Checks the input without throwing; on success the result holds the 11 digits.
     */
    public static function validate(#[\SensitiveParameter] string $input): ValidationResult
    {
        $value = self::check($input);

        return $value instanceof Reason ? ValidationResult::invalid($value) : ValidationResult::valid($value);
    }

    public static function isValid(#[\SensitiveParameter] string $input): bool
    {
        return is_string(self::check($input));
    }

    /**
     * @throws InvalidCpfException
     */
    public static function parse(#[\SensitiveParameter] string $input): self
    {
        $value = self::check($input);
        if ($value instanceof Reason) {
            throw new InvalidCpfException($value);
        }

        return new self($value);
    }

    public static function tryParse(#[\SensitiveParameter] string $input): ?self
    {
        $value = self::check($input);

        return $value instanceof Reason ? null : new self($value);
    }

    /**
     * The canonical form: 11 digits, leading zeros kept.
     *
     * @throws InvalidCpfException
     */
    public static function normalize(#[\SensitiveParameter] string $input): string
    {
        return self::parse($input)->digits;
    }

    /**
     * The presentation form: 000.000.000-00.
     *
     * @throws InvalidCpfException
     */
    public static function format(#[\SensitiveParameter] string $input): string
    {
        return self::parse($input)->formatted();
    }

    /**
     * The 11 digits.
     */
    public function value(): string
    {
        return $this->digits;
    }

    public function formatted(): string
    {
        return substr($this->digits, 0, 3) . '.' . substr($this->digits, 3, 3) . '.'
            . substr($this->digits, 6, 3) . '-' . substr($this->digits, 9, 2);
    }

    public function equals(self $other): bool
    {
        return $this->digits === $other->digits;
    }

    public function __toString(): string
    {
        return $this->digits;
    }

    private static function check(string $input): string|Reason
    {
        $value = Input::clean($input, self::MAX_LENGTH);
        if ($value instanceof Reason) {
            return $value;
        }
        if (preg_match('/\A(?:\d{11}|\d{3}\.\d{3}\.\d{3}-\d{2})\z/', $value) !== 1) {
            return preg_match('/\A[\d.\- ]+\z/', $value) === 1 ? Reason::InvalidFormat : Reason::InvalidCharacter;
        }
        $digits = str_replace(['.', '-'], '', $value);
        if (Input::isRepeated($digits)) {
            return Reason::RepeatedDigits;
        }
        if (Modulo11::digits(substr($digits, 0, 9), 11) !== substr($digits, 9)) {
            return Reason::InvalidCheckDigits;
        }

        return $digits;
    }
}
