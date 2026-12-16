<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 *
 * Financial data: a payout form receives a Pix key typed by the user. The library identifies
 * the type, refuses invalid keys and reports ambiguity instead of choosing; the user then picks
 * the type. Nothing here queries the DICT: existence and ownership are not checked.
 * All keys are synthetic.
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use GouveaTech\BrazilianData\Exception\AmbiguousPixKeyException;
use GouveaTech\BrazilianData\Exception\InvalidPixKeyException;
use GouveaTech\BrazilianData\PixKey;
use GouveaTech\BrazilianData\PixKeyType;

$typed = ['123.456.789-09', '12ABC34501DE35', 'Pagamentos@Example.COM', '+55 19 99999-8888', 'f47ac10b-58cc-4372-a567-0e02b2c3d479', '(19) 3333-4444', '11999988850'];

foreach ($typed as $input) {
    try {
        $key = PixKey::parse($input);
        echo str_pad($key->type()->value, 6), ' ', $key->value(), "\n";
    } catch (AmbiguousPixKeyException $e) {
        $types = implode(' or ', array_map(static fn (PixKeyType $t): string => $t->value, $e->types()));
        echo 'ask    ', $types, '?', "\n";
        // The user answers "phone":
        echo 'PHONE  ', PixKey::normalize($input, PixKeyType::Phone), " (type chosen by the user)\n";
    } catch (InvalidPixKeyException $e) {
        echo 'error  ', $e->reason()->value, "\n";
    }
}

/* Expected output:
CPF    12345678909
CNPJ   12ABC34501DE35
EMAIL  pagamentos@example.com
PHONE  +5519999998888
EVP    f47ac10b-58cc-4372-a567-0e02b2c3d479
error  not_mobile
ask    CPF or PHONE?
PHONE  +5511999988850 (type chosen by the user)
*/
