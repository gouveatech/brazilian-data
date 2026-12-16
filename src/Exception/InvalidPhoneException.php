<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\BrazilianData\Exception;

final class InvalidPhoneException extends InvalidValueException
{
    protected static function label(): string
    {
        return 'phone number';
    }
}
