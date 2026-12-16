<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace GouveaTech\BrazilianData;

/**
 * The result of PixKey::identify(): every Pix key type the input is a valid key of.
 *
 * - one candidate: the input is identified ({@see key()});
 * - several candidates: the input is ambiguous, and the library does not choose
 *   (an 11-digit number can be both a valid CPF and a valid mobile number);
 * - no candidate: {@see reason()} says why.
 *
 * Immutable.
 */
final class PixKeyIdentification
{
    /**
     * @param list<PixKey> $candidates
     */
    private function __construct(
        private readonly array $candidates,
        private readonly ?Reason $reason,
    ) {
    }

    /**
     * @internal
     *
     * @param list<PixKey> $candidates
     */
    public static function of(array $candidates, Reason $whenEmpty): self
    {
        return new self($candidates, $candidates === [] ? $whenEmpty : null);
    }

    /**
     * Exactly one type matches.
     */
    public function isIdentified(): bool
    {
        return count($this->candidates) === 1;
    }

    /**
     * More than one type matches.
     */
    public function isAmbiguous(): bool
    {
        return count($this->candidates) > 1;
    }

    /**
     * The key, when exactly one type matches; null when none or several do.
     */
    public function key(): ?PixKey
    {
        return count($this->candidates) === 1 ? $this->candidates[0] : null;
    }

    /**
     * Every matching key, in the order CPF, CNPJ, phone, e-mail, EVP.
     *
     * @return list<PixKey>
     */
    public function candidates(): array
    {
        return $this->candidates;
    }

    /**
     * The matching types, in the same order as candidates().
     *
     * @return list<PixKeyType>
     */
    public function types(): array
    {
        return array_map(static fn (PixKey $key): PixKeyType => $key->type(), $this->candidates);
    }

    /**
     * Why no type matched; Reason::Ambiguous when several did; null when exactly one did.
     */
    public function reason(): ?Reason
    {
        return $this->isAmbiguous() ? Reason::Ambiguous : $this->reason;
    }
}
