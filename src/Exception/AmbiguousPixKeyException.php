<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\BrazilianData\Exception;

use GouveaTech\BrazilianData\PixKeyType;
use GouveaTech\BrazilianData\Reason;

/**
 * Thrown by PixKey::parse() without a type when the input is a valid key of more than one type
 * (an 11-digit number that is both a valid CPF and a valid mobile number). Parse it again with
 * the type the user chose.
 */
final class AmbiguousPixKeyException extends InvalidPixKeyException
{
    /** @var list<PixKeyType> */
    private readonly array $types;

    /**
     * @param list<PixKeyType> $types
     */
    public function __construct(array $types)
    {
        $this->types = $types;
        parent::__construct(Reason::Ambiguous);
    }

    /**
     * The types the input is valid for.
     *
     * @return list<PixKeyType>
     */
    public function types(): array
    {
        return $this->types;
    }
}
