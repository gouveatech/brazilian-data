<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\BrazilianData\Internal;

use GouveaTech\BrazilianData\Reason;

/**
 * The checks every input goes through before any format is tried.
 *
 * @internal
 */
final class Input
{
    /** No accepted form of any value is longer than this; longer input is refused before it is scanned. */
    public const MAX_BYTES = 256;

    /**
     * Removes the ASCII spaces around the value and refuses anything outside printable ASCII.
     *
     * Every accepted format is made of printable ASCII characters, so a single byte outside
     * 0x20-0x7E is enough to refuse the input: NUL, control characters (including tab and line
     * breaks), DEL, invisible Unicode characters (zero-width space, BOM, bidirectional marks),
     * non-breaking spaces, accented letters, full-width digits and lookalike letters. Nothing is
     * removed or replaced besides the surrounding spaces.
     */
    public static function clean(string $input, int $maxLength): string|Reason
    {
        if (strlen($input) > self::MAX_BYTES) {
            return Reason::TooLong;
        }
        if (preg_match('/[^\x20-\x7E]/', $input) === 1) {
            return Reason::InvalidCharacter;
        }
        $value = trim($input, ' ');
        if ($value === '') {
            return Reason::Empty;
        }
        if (strlen($value) > $maxLength) {
            return Reason::TooLong;
        }

        return $value;
    }

    /**
     * ASCII-only uppercase, independent of the process locale.
     */
    public static function upper(string $value): string
    {
        return strtr($value, 'abcdefghijklmnopqrstuvwxyz', 'ABCDEFGHIJKLMNOPQRSTUVWXYZ');
    }

    /**
     * ASCII-only lowercase, independent of the process locale.
     */
    public static function lower(string $value): string
    {
        return strtr($value, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz');
    }

    /**
     * True when every character of a non-empty string is one and the same.
     */
    public static function isRepeated(string $value): bool
    {
        return $value !== '' && strspn($value, $value[0]) === strlen($value);
    }
}
