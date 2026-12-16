<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\BrazilianData;

use GouveaTech\BrazilianData\Exception\InvalidCepException;
use GouveaTech\BrazilianData\Internal\Input;

/**
 * CEP (Código de Endereçamento Postal): eight digits, presented as 00000-000 (Correios).
 *
 * Accepted input: 8 digits ("01310100") or the mask ("01310-100"), with optional spaces around
 * it. Validation is structural only: the library never looks the CEP up, and a structurally
 * valid CEP may not correspond to any address.
 *
 * Immutable value object; static methods never keep state.
 */
final class Cep implements \Stringable
{
    /** Inputs longer than this are refused as too long before any format is tried. */
    private const MAX_LENGTH = 32;

    private function __construct(private readonly string $digits)
    {
    }

    /**
     * Checks the input without throwing; on success the result holds the 8 digits.
     */
    public static function validate(string $input): ValidationResult
    {
        $value = self::check($input);

        return $value instanceof Reason ? ValidationResult::invalid($value) : ValidationResult::valid($value);
    }

    public static function isValid(string $input): bool
    {
        return is_string(self::check($input));
    }

    /**
     * @throws InvalidCepException
     */
    public static function parse(string $input): self
    {
        $value = self::check($input);
        if ($value instanceof Reason) {
            throw new InvalidCepException($value);
        }

        return new self($value);
    }

    public static function tryParse(string $input): ?self
    {
        $value = self::check($input);

        return $value instanceof Reason ? null : new self($value);
    }

    /**
     * The canonical form: 8 digits, leading zeros kept.
     *
     * @throws InvalidCepException
     */
    public static function normalize(string $input): string
    {
        return self::parse($input)->digits;
    }

    /**
     * The presentation form: 00000-000.
     *
     * @throws InvalidCepException
     */
    public static function format(string $input): string
    {
        return self::parse($input)->formatted();
    }

    /**
     * The 8 digits.
     */
    public function value(): string
    {
        return $this->digits;
    }

    public function formatted(): string
    {
        return substr($this->digits, 0, 5) . '-' . substr($this->digits, 5);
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
        if (preg_match('/\A(?:\d{8}|\d{5}-\d{3})\z/', $value) !== 1) {
            return preg_match('/\A[\d\- ]+\z/', $value) === 1 ? Reason::InvalidFormat : Reason::InvalidCharacter;
        }

        return str_replace('-', '', $value);
    }
}
