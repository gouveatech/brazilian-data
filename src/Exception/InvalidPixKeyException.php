<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\BrazilianData\Exception;

class InvalidPixKeyException extends InvalidValueException
{
    protected static function label(): string
    {
        return 'Pix key';
    }
}
