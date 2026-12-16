<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\BrazilianData\Exception;

use GouveaTech\BrazilianData\Reason;

/**
 * Thrown by parse(), normalize() and format() when the input is refused. The message names the
 * kind of value and the reason, never the value itself.
 */
abstract class InvalidValueException extends \InvalidArgumentException implements BrazilianDataException
{
    private readonly Reason $reason;

    public function __construct(Reason $reason)
    {
        $this->reason = $reason;
        parent::__construct(sprintf('Invalid %s: %s', static::label(), $reason->message()));
    }

    public function reason(): Reason
    {
        return $this->reason;
    }

    abstract protected static function label(): string;
}
