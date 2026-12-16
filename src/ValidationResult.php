<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\BrazilianData;

/**
 * The outcome of a validate() call: either the canonical value or the reason it was refused.
 * Immutable; never throws.
 */
final class ValidationResult
{
    private function __construct(
        private readonly ?string $value,
        private readonly ?Reason $reason,
    ) {
    }

    /**
     * @internal
     */
    public static function valid(string $value): self
    {
        return new self($value, null);
    }

    /**
     * @internal
     */
    public static function invalid(Reason $reason): self
    {
        return new self(null, $reason);
    }

    public function isValid(): bool
    {
        return $this->reason === null;
    }

    /**
     * The canonical value (CPF and CNPJ without punctuation, CEP with 8 digits, phone in E.164,
     * Pix key in the DICT format), or null when the input was refused.
     */
    public function value(): ?string
    {
        return $this->value;
    }

    /**
     * Why the input was refused, or null when it is valid.
     */
    public function reason(): ?Reason
    {
        return $this->reason;
    }

    /**
     * A generic message for the reason (never containing the input), or null when it is valid.
     */
    public function message(): ?string
    {
        return $this->reason?->message();
    }
}
