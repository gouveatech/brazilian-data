<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\BrazilianData;

/**
 * The family a {@see Reason} belongs to.
 */
enum ErrorKind: string
{
    /** The input could not be reduced to the canonical form: empty, too long, forbidden character, lowercase CNPJ. */
    case Normalization = 'normalization';
    /** The input is in an accepted form but is not a valid value: format, check digits, area code... */
    case Invalid = 'invalid';
    /** The input is a kind of value the library does not handle: special numbers, foreign numbers, unknown Pix key type. */
    case Unsupported = 'unsupported';
    /** The input is valid in more than one way and the library will not choose. */
    case Ambiguous = 'ambiguous';
}
