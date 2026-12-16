<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\BrazilianData\Internal;

/**
 * The 67 Códigos Nacionais (area codes, "DDD") in use, from Anatel's Plano Geral de Códigos
 * Nacionais (open data file pgcn/Codigos_Nacionais.csv, generated on 2026-12-14, 5,571 municipalities
 * marked VIGENTE). See docs/REFERENCES.md.
 *
 * @internal
 */
final class AreaCodes
{
    private const CODES = [
        '11', '12', '13', '14', '15', '16', '17', '18', '19', '21', '22', '24', '27', '28',
        '31', '32', '33', '34', '35', '37', '38', '41', '42', '43', '44', '45', '46', '47',
        '48', '49', '51', '53', '54', '55', '61', '62', '63', '64', '65', '66', '67', '68',
        '69', '71', '73', '74', '75', '77', '79', '81', '82', '83', '84', '85', '86', '87',
        '88', '89', '91', '92', '93', '94', '95', '96', '97', '98', '99',
    ];

    public static function contains(string $code): bool
    {
        return in_array($code, self::CODES, true);
    }

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return self::CODES;
    }
}
