<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 *
 * Registration form: validate CPF, mobile phone and CEP without throwing, report one stable
 * error code per field and store the canonical values. All data is synthetic.
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use GouveaTech\BrazilianData\Cep;
use GouveaTech\BrazilianData\Cpf;
use GouveaTech\BrazilianData\Phone;

$submissions = [
    ['cpf' => '123.456.789-09', 'phone' => '(19) 99999-8888', 'cep' => '01310-100'],
    ['cpf' => '111.111.111-11', 'phone' => '99999-8888', 'cep' => '1310-100'],
];

foreach ($submissions as $i => $form) {
    $checks = [
        'cpf' => Cpf::validate($form['cpf']),
        'phone' => Phone::validate($form['phone']),
        'cep' => Cep::validate($form['cep']),
    ];
    $errors = [];
    foreach ($checks as $field => $result) {
        if (!$result->isValid()) {
            $errors[$field] = $result->reason()?->value;
        }
    }
    if ($errors !== []) {
        echo "Form #$i refused: ", json_encode($errors), "\n";
        continue;
    }
    // Store canonical values; format only for display.
    $cpf = Cpf::parse($form['cpf']);
    $phone = Phone::parse($form['phone']);
    $cep = Cep::parse($form['cep']);
    $row = ['cpf' => $cpf->value(), 'phone' => $phone->e164(), 'cep' => $cep->value()];
    echo "Form #$i stored: ", json_encode($row), "\n";
    echo '  shown as ', $cpf->formatted(), ' | ', $phone->formatted(), ' | ', $cep->formatted(), "\n";
}

/* Expected output:
Form #0 stored: {"cpf":"12345678909","phone":"+5519999998888","cep":"01310100"}
  shown as 123.456.789-09 | (19) 99999-8888 | 01310-100
Form #1 refused: {"cpf":"repeated_digits","phone":"missing_area_code","cep":"invalid_format"}
*/
