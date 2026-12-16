<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 *
 * E-commerce checkout: the buyer document may be a CPF or a CNPJ (numeric or alphanumeric),
 * the shipping CEP is only checked for structure (no address lookup is made). All data is
 * synthetic.
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use GouveaTech\BrazilianData\Cep;
use GouveaTech\BrazilianData\Cnpj;
use GouveaTech\BrazilianData\Cpf;

function buyerDocument(string $input): string
{
    if ($cpf = Cpf::tryParse($input)) {
        return 'CPF ' . $cpf->formatted();
    }
    if ($cnpj = Cnpj::tryParse($input)) {
        return 'CNPJ ' . $cnpj->formatted() . ($cnpj->isAlphanumeric() ? ' (alphanumeric)' : '');
    }

    return 'refused';
}

foreach (['12345678909', '12.345.678/0001-95', '12ABC34501DE35', '12ABC34501DE36'] as $document) {
    echo str_pad($document, 20), ' => ', buyerDocument($document), "\n";
}

$shipping = Cep::tryParse('13165000');
echo 'Ship to CEP ', $shipping?->formatted() ?? 'invalid', " (structure only, address not looked up)\n";

/* Expected output:
12345678909          => CPF 123.456.789-09
12.345.678/0001-95   => CNPJ 12.345.678/0001-95
12ABC34501DE35       => CNPJ 12.ABC.345/01DE-35 (alphanumeric)
12ABC34501DE36       => refused
Ship to CEP 13165-000 (structure only, address not looked up)
*/
