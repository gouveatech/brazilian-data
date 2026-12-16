<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\BrazilianData\Internal;

/**
 * Module 11 check digit, as used by the CPF and the CNPJ.
 *
 * Each character is worth its ASCII code minus 48 (so "0".."9" are worth 0..9 and "A".."Z" are
 * worth 17..42, as published by the Receita Federal for the alphanumeric CNPJ). Weights start
 * at 2 on the rightmost character and grow by one to the left; after $maxWeight they start
 * again at 2. When the remainder of the weighted sum divided by 11 is 0 or 1, the digit is 0;
 * otherwise it is 11 minus the remainder.
 *
 * @internal
 */
final class Modulo11
{
    /**
     * @param string $characters digits and uppercase ASCII letters only (checked by the caller)
     */
    public static function digit(string $characters, int $maxWeight): string
    {
        $sum = 0;
        $weight = 2;
        for ($i = strlen($characters) - 1; $i >= 0; $i--) {
            $sum += (ord($characters[$i]) - 48) * $weight;
            $weight = $weight === $maxWeight ? 2 : $weight + 1;
        }
        $remainder = $sum % 11;

        return (string) ($remainder < 2 ? 0 : 11 - $remainder);
    }

    /**
     * The two check digits of $base: the second one is computed over $base plus the first.
     */
    public static function digits(string $base, int $maxWeight): string
    {
        $first = self::digit($base, $maxWeight);

        return $first . self::digit($base . $first, $maxWeight);
    }
}
