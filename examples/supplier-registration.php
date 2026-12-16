<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 *
 * Supplier registration in an ERP: CNPJs arrive from spreadsheets in mixed case. Lowercase is
 * refused unless the import explicitly uppercases it; branches are grouped by CNPJ root.
 * All data is synthetic.
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use GouveaTech\BrazilianData\Cnpj;

$rows = ['12.345.678/0001-95', '12.345.678/000A-08', '12abc34501de35', '12ABC34501DE35', 'AA345678000329'];

echo "Strict (default):\n";
foreach ($rows as $row) {
    $result = Cnpj::validate($row);
    echo '  ', str_pad($row, 20), ' ', $result->isValid() ? 'ok' : $result->reason()?->value, "\n";
}

echo "Import that uppercases explicitly:\n";
$byRoot = [];
foreach ($rows as $row) {
    $cnpj = Cnpj::tryParse($row, acceptLowercase: true);
    if ($cnpj === null) {
        echo '  skipped: ', Cnpj::validate($row, true)->reason()?->value, "\n";
        continue;
    }
    $byRoot[$cnpj->root()][$cnpj->order()] = $cnpj->formatted();
}
foreach ($byRoot as $root => $establishments) {
    echo '  root ', $root, ': ', implode(', ', $establishments), "\n";
}

/* Expected output:
Strict (default):
  12.345.678/0001-95   ok
  12.345.678/000A-08   ok
  12abc34501de35       lowercase_not_allowed
  12ABC34501DE35       ok
  AA345678000329       invalid_check_digits
Import that uppercases explicitly:
  skipped: invalid_check_digits
  root 12345678: 12.345.678/0001-95, 12.345.678/000A-08
  root 12ABC345: 12.ABC.345/01DE-35
*/
