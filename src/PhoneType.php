<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\BrazilianData;

/**
 * The kind of a Brazilian phone number, from the first digit of the subscriber number.
 */
enum PhoneType: string
{
    /** STFC (fixed line): 8 digits starting with 2, 3, 4 or 5. */
    case Landline = 'landline';
    /** SMP (mobile): 9 digits starting with 8 or 9. */
    case Mobile = 'mobile';
}
