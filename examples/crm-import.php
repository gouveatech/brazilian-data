<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 *
 * CRM import: phone numbers typed in many ways are normalized to E.164 to find duplicates.
 * Numbers without an area code are never completed with a guessed one. All data is synthetic.
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use GouveaTech\BrazilianData\Phone;

$contacts = [
    'Ana' => '(19) 99999-8888',
    'Bruno' => '+55 19 99999-8888',
    'Carla' => '19 3333-4444',
    'Davi' => '99999-8888',
    'Elis' => '0800 123 4567',
    'Fabio' => '+1 202 555 0100',
];

$byNumber = [];
foreach ($contacts as $name => $typed) {
    $result = Phone::validate($typed);
    if (!$result->isValid()) {
        echo str_pad($name, 6), ' needs review: ', $result->reason()?->value, ' (', $result->reason()?->kind()->value, ")\n";
        continue;
    }
    $phone = Phone::parse($typed);
    $byNumber[$phone->e164()][] = $name;
    echo str_pad($name, 6), ' ', $phone->e164(), ' ', $phone->type()->value, "\n";
}
foreach ($byNumber as $e164 => $names) {
    if (count($names) > 1) {
        echo 'Duplicate ', $e164, ': ', implode(' and ', $names), "\n";
    }
}

/* Expected output:
Ana    +5519999998888 mobile
Bruno  +5519999998888 mobile
Carla  +551933334444 landline
Davi   needs review: missing_area_code (invalid)
Elis   needs review: unsupported_number (unsupported)
Fabio  needs review: unsupported_country (unsupported)
Duplicate +5519999998888: Ana and Bruno
*/
