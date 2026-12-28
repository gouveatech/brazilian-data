# GouveaTech Brazilian Data

[![CI](https://github.com/gouveatech/brazilian-data/actions/workflows/ci.yml/badge.svg)](https://github.com/gouveatech/brazilian-data/actions/workflows/ci.yml)
[![License: source-available](https://img.shields.io/badge/license-source--available-orange.svg)](LICENSE)

PHP library for validating, normalizing and formatting Brazilian data: CPF, numeric and alphanumeric CNPJ, postal codes (CEP), phone numbers and Pix keys. Zero runtime dependencies.

[Leia em português](README.pt-BR.md)

- PHP 8.1 to 8.5. No runtime dependency and no PHP extension beyond the core (PCRE).
- **Alphanumeric CNPJ** (Receita Federal, July 2026) and the traditional numeric CNPJ in one component.
- Offline and deterministic: no HTTP request, no database, no telemetry, no logging, no locale dependence.
- Strict input: only documented formats are accepted, nothing is silently stripped to turn an invalid value into a valid one.
- Pix key identification that reports ambiguity instead of guessing.
- Error messages never contain the document, phone number or key that was checked.

> **Status:** 0.3.x is the current stable series. The package remains pre-1.0, so a future minor release may change the API.

> **Valid is not registered.** A CPF or CNPJ that passes is only mathematically valid; a CEP or phone number that passes is only structurally valid; a Pix key that passes only has the right format. None of this proves that the document is registered or regular at the Receita Federal, that the address exists, that the phone is in service (or has WhatsApp), or that the Pix key exists and belongs to anyone. This library is not an official product of the Receita Federal, the Ministério da Fazenda, the Correios, Anatel or the Banco Central do Brasil.

## Installation

```bash
composer require gouveatech/brazilian-data
```

Until version 0.1.0 the package was published as `gouveatech/brazil`, with the namespace
`GouveaTech\Brazil`. To migrate, require `gouveatech/brazilian-data`, remove `gouveatech/brazil`,
replace the namespace with `GouveaTech\BrazilianData` and `BrazilException` with
`BrazilianDataException`. Nothing else changed; see the [changelog](CHANGELOG.md).

The `gouveatech/brazil` entry has been removed from Packagist and can no longer be installed.
Packagist still lists 0.1.0 under `gouveatech/brazilian-data`, but that tag ships the old
`GouveaTech\Brazil` namespace, so require `^0.2`.

## Quick start

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\BrazilianData\Cep;
use GouveaTech\BrazilianData\Cnpj;
use GouveaTech\BrazilianData\Cpf;
use GouveaTech\BrazilianData\Phone;
use GouveaTech\BrazilianData\PixKey;

var_dump(Cpf::isValid('123.456.789-09'));
echo Cnpj::format('12ABC34501DE35'), "\n";
echo Cnpj::normalize('12.345.678/0001-95'), "\n";
echo Cep::format('01310100'), "\n";
echo Phone::normalize('(19) 99999-8888'), "\n";
echo PixKey::identify('pix@example.com')->key()?->type()->value, "\n";
```

```text
bool(true)
12.ABC.345/01DE-35
12345678000195
01310-100
+5519999998888
EMAIL
```

## What "valid" means

| Component | Checked | Not checked |
|---|---|---|
| `Cpf` | structure, check digits, repeated-digit placeholders | registration and status at the Receita Federal |
| `Cnpj` | structure (numeric or alphanumeric), check digits | registration, status, head office or branch |
| `Cep` | structure (8 digits) | existence of the address (no ViaCEP or Correios lookup) |
| `Phone` | area code in use, landline or mobile number range | whether the number is in service, its carrier, WhatsApp |
| `PixKey` | type and format as stored by the DICT, check digits of CPF and CNPJ keys | existence, ownership or availability in the DICT |

## API

Every component (`Cpf`, `Cnpj`, `Cep`, `Phone`, `PixKey`) has the same static methods:

| Method | Returns | On invalid input |
|---|---|---|
| `validate($input)` | `ValidationResult`: `isValid()`, `value()` (canonical), `reason()`, `message()` | never throws |
| `isValid($input)` | `bool` | `false` |
| `parse($input)` | an immutable value object | throws `Invalid…Exception` |
| `tryParse($input)` | the value object or `null` | `null` |
| `normalize($input)` | the canonical string (what to store) | throws |
| `format($input)` | the presentation string (what to show); not on `PixKey` | throws |

`Cnpj` methods take an extra `bool $acceptLowercase = false`; `PixKey` methods take an optional
`?PixKeyType $type`. Value objects are final and immutable, built only through these methods, and
offer `value()`, `formatted()`, `equals()` and `__toString()` (the canonical form), plus methods
specific to each component.

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\BrazilianData\Cpf;

$result = Cpf::validate('123.456.789-00');
var_dump($result->isValid());
echo $result->reason()->value, "\n";
echo $result->message(), "\n";

$cpf = Cpf::parse(' 123.456.789-09 ');
echo $cpf->value(), ' ', $cpf->formatted(), "\n";
var_dump(Cpf::tryParse('not a CPF'));
```

```text
bool(false)
invalid_check_digits
The check digits are not valid.
12345678909 123.456.789-09
NULL
```

## CPF

Accepted input: **11 digits** or the **full mask** `000.000.000-00`, with optional spaces around
it. Canonical form: 11 digits, leading zeros kept. Presentation: `000.000.000-00`.

The check digits use module 11 (weights 10 to 2, then 11 to 2; a remainder of 0 or 1 gives 0).
The ten sequences of one repeated digit (`000.000.000-00` to `999.999.999-99`) satisfy the
algorithm and are refused with `Reason::RepeatedDigits`. Partial masks (`123.456.78909`), other
separators and anything else are refused: the library never strips characters to make an input
fit.

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\BrazilianData\Cpf;

foreach (['00000000191', '000.000.001-91', '111.111.111-11', '123.456.78909', '123 456 789 09', '191'] as $input) {
    $result = Cpf::validate($input);
    echo str_pad($input, 16), $result->isValid() ? 'valid ' . Cpf::format($input) : $result->reason()->value, "\n";
}
```

```text
00000000191     valid 000.000.001-91
000.000.001-91  valid 000.000.001-91
111.111.111-11  repeated_digits
123.456.78909   invalid_format
123 456 789 09  invalid_format
191             invalid_format
```

## CNPJ: numeric and alphanumeric

One component validates both. A CNPJ has 14 positions: 12 alphanumeric characters (digits `0`-`9`
and uppercase letters `A`-`Z`: the root in positions 1-8 and the order number in positions 9-12)
followed by **2 numeric check digits**. Following the Receita Federal, every character is worth
its **ASCII code minus 48** (`0`-`9` = 0-9, `A` = 17 ... `Z` = 42) and the check digits use module
11 with weights 2 to 9 from the right, restarting after the eighth character. A numeric CNPJ is
simply one without letters, so every existing CNPJ keeps validating with the same digits.

Accepted input: **14 characters** or the **full mask** `XX.XXX.XXX/XXXX-XX` (the same mask for
both kinds), with optional spaces around it. Canonical form: 14 characters, uppercase, leading
zeros kept. A CNPJ is a string, never an integer.

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\BrazilianData\Cnpj;

// Official example of the Receita Federal (FAQ, question 14).
$cnpj = Cnpj::parse('12.ABC.345/01DE-35');
echo $cnpj->value(), "\n";
echo $cnpj->formatted(), "\n";
echo $cnpj->root(), ' ', $cnpj->order(), ' ', $cnpj->checkDigits(), "\n";
var_dump($cnpj->isAlphanumeric());

// Numeric CNPJs are unchanged, leading zeros included.
echo Cnpj::format('00000000000191'), "\n";
var_dump(Cnpj::parse('12.345.678/0001-95')->isAlphanumeric());
```

```text
12ABC34501DE35
12.ABC.345/01DE-35
12ABC345 01DE 35
bool(true)
00.000.000/0001-91
bool(false)
```

**Lowercase letters** are refused by default (`Reason::LowercaseNotAllowed`), so that a value is
never changed without the caller asking. Pass `acceptLowercase: true` to uppercase ASCII `a`-`z`
explicitly:

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\BrazilianData\Cnpj;

echo Cnpj::validate('12abc34501de35')->reason()->value, "\n";
echo Cnpj::normalize('12abc34501de35', acceptLowercase: true), "\n";

foreach (['12ABC34501DEA5', "12\u{0410}BC34501DE35", "12\u{00C1}BC34501DE35", '00000000000000'] as $input) {
    echo Cnpj::validate($input)->reason()->value, "\n";
}
```

```text
lowercase_not_allowed
12ABC34501DE35
invalid_format
invalid_character
invalid_character
repeated_digits
```

Letters are refused in the check digit positions; accented letters, lookalike letters from other
alphabets (the Cyrillic A, U+0410, above), full-width characters and symbols are refused before any
check. `00.000.000/0000-00`, the only repeated sequence that satisfies the check digits, is
refused as a placeholder.

Two facts about the official algorithm worth knowing:

- Characters whose values differ by a multiple of 11 have the same effect on module 11 (for
  example `1` = 1 and `G` = 23), so swapping one for the other keeps the check digits. Every
  digit-for-digit change is detected.
- The Receita Federal FAQ (question 23) prints the example `AA345678/0003-29`; the published
  algorithm gives `86` for that base. The library follows the algorithm. See
  [docs/REFERENCES.md](docs/REFERENCES.md).

## CEP

Accepted input: **8 digits** or `00000-000`, with optional spaces around it. Canonical form: 8
digits, leading zeros kept. Presentation: `00000-000`. The old notation with a dot
(`01.310-100`) and other separators are refused. The library never looks a CEP up: address
lookup is out of scope.

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\BrazilianData\Cep;

echo Cep::format('01310100'), "\n";
echo Cep::normalize('01310-100'), "\n";
foreach (['1310100', '01.310-100', '01310 100'] as $input) {
    echo str_pad($input, 12), Cep::validate($input)->reason()->value, "\n";
}
```

```text
01310-100
01310100
1310100     invalid_format
01.310-100  invalid_character
01310 100   invalid_format
```

## Phone numbers

Brazilian landline and mobile numbers **with area code**, following Anatel's numbering plan:

- area code (DDD): one of the **67 Códigos Nacionais in use** (`Phone::areaCodes()`);
- landline (STFC): 8 digits starting with **2, 3, 4 or 5**;
- mobile (SMP): 9 digits starting with **9 or 8**.

Accepted input: an optional `+55` (optionally followed by one space), the area code (optionally
in parentheses) and the number; single spaces or hyphens may separate groups of digits. Canonical
form: **E.164** (`+5519999998888`). Presentation: `(19) 3333-4444` and `(19) 99999-8888`.

| Input | Result |
|---|---|
| `(19) 99999-8888`, `19 99999-8888`, `19999998888`, `+55 19 99999-8888`, `+5519999998888` | valid |
| spaces, hyphens, parentheses around the area code | accepted as separators |
| `99999-8888` (no area code) | `missing_area_code`: the area code is never guessed |
| `019 3333-4444`, `0 21 19 99999-8888` (national prefix, carrier code), `00 55 …` | `unsupported_number`: carrier codes are never read as part of the number |
| `5519999998888` (55 without `+`) | `invalid_format` |
| `+1 202 555 0100` (other country) | `unsupported_country` |
| `0800 123 4567`, `0300…`, `0500…`, `0900…`, `190` | `unsupported_number` (non-geographic and service numbers are out of scope in 0.2) |
| `… ramal 21`, `… x21`, `;ext=21`, `#21` (extensions), letters, dots | `invalid_character` |
| `19 9999-8888` (old 8-digit mobile) | `invalid_subscriber_number` |

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\BrazilianData\Phone;

$phone = Phone::parse('+55 (19) 99999-8888');
echo $phone->e164(), "\n";
echo $phone->formatted(), "\n";
echo $phone->formattedInternational(), "\n";
echo $phone->areaCode(), ' ', $phone->number(), ' ', $phone->type()->value, "\n";
echo Phone::format('1933334444'), "\n";

foreach (['99999-8888', '20 99999-8888', '0800 123 4567', '+1 202 555 0100', '19 9999-8888'] as $input) {
    echo str_pad($input, 18), Phone::validate($input)->reason()->value, "\n";
}
```

```text
+5519999998888
(19) 99999-8888
+55 19 99999-8888
19 999998888 mobile
(19) 3333-4444
99999-8888        missing_area_code
20 99999-8888     invalid_area_code
0800 123 4567     unsupported_number
+1 202 555 0100   unsupported_country
19 9999-8888      invalid_subscriber_number
```

Anatel changes the ranges on 2027-03-01 (Resolution 777/2025): today 8-digit codes starting with
`6` and 9-digit codes starting with `7` are also assigned; after that date `6` moves to SCM
(fixed broadband voice) and `7` is reserved. To give the same answer before and after, the
library accepts only the ranges both texts assign to landlines and mobiles (2-5 and 8-9) and
refuses the rest with `invalid_subscriber_number`.

## Pix keys

Structural identification and validation of the five DICT key types, in the format the DICT
stores them (Manual Operacional do DICT 8.5):

| Type (`PixKeyType`) | Canonical form | Rules |
|---|---|---|
| `Cpf` (`CPF`) | 11 digits | CPF rules above; the mask is accepted and removed |
| `Cnpj` (`CNPJ`) | 14 characters | CNPJ rules above, **numeric or alphanumeric**; lowercase refused |
| `Phone` (`PHONE`) | `+5519999998888` | a Brazilian **mobile** number; landlines refused (`not_mobile`) |
| `Email` (`EMAIL`) | lowercase | at most **77** characters, the regular expression of the DICT API; ASCII uppercase is lowercased |
| `Evp` (`EVP`) | `f47ac10b-58cc-4372-a567-0e02b2c3d479` | UUID 8-4-4-4-12 with the RFC 4122 variant and version 1-8; uppercase hex is lowercased; braces, `urn:uuid:` and missing hyphens refused |

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\BrazilianData\PixKey;

foreach (['123.456.789-09', '12ABC34501DE35', 'Pix@Example.COM', '(19) 99999-8888', 'F47AC10B-58CC-4372-A567-0E02B2C3D479'] as $input) {
    $key = PixKey::parse($input);
    echo str_pad($key->type()->value, 6), $key->value(), "\n";
}
foreach (['(19) 3333-4444', '12abc34501de35', '00000000-0000-0000-0000-000000000000', 'abc'] as $input) {
    echo str_pad($input, 38), PixKey::validate($input)->reason()->value, "\n";
}
```

```text
CPF   12345678909
CNPJ  12ABC34501DE35
EMAIL pix@example.com
PHONE +5519999998888
EVP   f47ac10b-58cc-4372-a567-0e02b2c3d479
(19) 3333-4444                        not_mobile
12abc34501de35                        lowercase_not_allowed
00000000-0000-0000-0000-000000000000  invalid_format
abc                                   unknown_type
```

**Alphanumeric CNPJ as a Pix key.** Since revision 8.4 of the DICT manual (2026-07-01), the DICT
stores CNPJ keys "em formato alfanumérico, com 14 caracteres", and the Receita Federal FAQ
(question 46) confirms that alphanumeric CNPJs can be Pix keys. The library therefore accepts
them. The two checks stay separate in the code: a Pix CNPJ key must pass every `Cnpj` rule, and
then the Pix rule (no punctuation in the canonical form). The older DICT API specification on
GitHub, marked obsolete by the Banco Central, still shows a numeric-only CNPJ expression.

### Ambiguity policy

`PixKey::identify()` returns **every type the input is a valid key of**, and never picks one
silently. An input is only tried as the types its written form allows: `@` means e-mail, a
leading `+` means phone, the UUID shape means EVP, the CPF or CNPJ masks mean that document, a
phone written with parentheses or separators means phone. **Eleven bare digits** may be a CPF or
a mobile number typed without `+55`: when both readings are valid, the result is ambiguous.

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\BrazilianData\Exception\AmbiguousPixKeyException;
use GouveaTech\BrazilianData\PixKey;
use GouveaTech\BrazilianData\PixKeyType;

$identification = PixKey::identify('11999988850');
var_dump($identification->isAmbiguous());
foreach ($identification->candidates() as $candidate) {
    echo $candidate->type()->value, ' ', $candidate->value(), "\n";
}

try {
    PixKey::parse('11999988850');
} catch (AmbiguousPixKeyException $e) {
    echo $e->reason()->value, ': ', implode(', ', array_map(fn (PixKeyType $t) => $t->value, $e->types())), "\n";
}

// The type chosen by the user settles it, and so does an unambiguous written form.
echo PixKey::normalize('11999988850', PixKeyType::Phone), "\n";
echo PixKey::parse('119.999.888-50')->type()->value, "\n";
echo PixKey::parse('19999998888')->type()->value, "\n";
```

```text
bool(true)
CPF 11999988850
PHONE +5511999988850
ambiguous: CPF, PHONE
+5511999988850
CPF
PHONE
```

`19999998888` is identified as a phone because its CPF check digits are wrong; an 11-digit input
valid as neither gives `unknown_type`. With a type (`PixKey::parse($input, PixKeyType::Cpf)`),
the input is checked as that type only. The library never queries the DICT, never creates or
registers keys and never makes payments.

## Normalization

Every input first goes through the same checks, in this order:

1. Longer than the limit of the component (32 characters; 40 for phones; 77 for e-mail keys;
   256 bytes for any input): `too_long`, before the input is scanned.
2. Any byte outside printable ASCII: `invalid_character`. This covers NUL, control characters
   (tab and line breaks included), DEL, invalid UTF-8, invisible characters (zero-width space,
   BOM, bidirectional marks), non-breaking and other Unicode spaces, accented letters, full-width
   digits and lookalike letters from other alphabets.
3. ASCII spaces around the value are removed. Nothing else is ever removed.
4. Only the documented formats of the component are accepted.

The only other transformations are the documented ones: removing the CPF, CNPJ and CEP masks;
uppercasing a CNPJ when `acceptLowercase` is true; lowercasing ASCII letters of e-mail and EVP
keys; reading phone separators and `+55`. There is no conversion to integer or float, no
dependence on the process locale (`setlocale()`), and leading zeros are always kept.

| Component | Canonical (store) | Presentation (show) |
|---|---|---|
| CPF | `12345678909` | `123.456.789-09` |
| CNPJ | `12ABC34501DE35` | `12.ABC.345/01DE-35` |
| CEP | `01310100` | `01310-100` |
| Phone | `+5519999998888` | `(19) 99999-8888` |
| Pix key | DICT format | the canonical form |

## Exceptions and reasons

`parse()`, `normalize()` and `format()` throw `InvalidCpfException`, `InvalidCnpjException`,
`InvalidCepException`, `InvalidPhoneException` or `InvalidPixKeyException`; ambiguous Pix keys
throw `AmbiguousPixKeyException` (a subclass of `InvalidPixKeyException`, with `types()`). All
extend `InvalidValueException`, which extends `\InvalidArgumentException` and implements
`BrazilianDataException`. `reason()` returns a `Reason`; the message is generic (`Invalid CPF: The
check digits are not valid.`) and **never contains the input**. `validate()`, `isValid()`,
`tryParse()` and `identify()` never throw.

Each `Reason` has a stable string value and belongs to an `ErrorKind`:

| Kind | Reasons | Meaning |
|---|---|---|
| `normalization` | `empty`, `too_long`, `invalid_character`, `lowercase_not_allowed` | the input could not be reduced to a canonical form |
| `invalid` | `invalid_format`, `invalid_check_digits`, `repeated_digits`, `missing_area_code`, `invalid_area_code`, `invalid_subscriber_number`, `not_mobile` | the input is in an accepted form but is not a valid value |
| `unsupported` | `unsupported_number`, `unsupported_country`, `unknown_type` | a kind of value outside the scope of the library |
| `ambiguous` | `ambiguous` | valid in more than one way; the library will not choose |

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\BrazilianData\Exception\BrazilianDataException;
use GouveaTech\BrazilianData\Phone;

try {
    Phone::parse('0800 123 4567');
} catch (BrazilianDataException $e) {
    echo get_class($e), "\n", $e->getMessage(), "\n", $e->reason()->value, ' / ', $e->reason()->kind()->value, "\n";
}
```

```text
GouveaTech\BrazilianData\Exception\InvalidPhoneException
Invalid phone number: This kind of phone number is not supported.
unsupported_number / unsupported
```

## Use cases

Runnable examples, with their expected output, are in [examples/](examples/):

- [Registration form](examples/registration-form.php): CPF, mobile phone and CEP with one stable error code per field.
- [E-commerce checkout](examples/checkout.php): buyer document as CPF or CNPJ (numeric or alphanumeric), shipping CEP.
- [Supplier registration in an ERP](examples/supplier-registration.php): CNPJs from spreadsheets, explicit uppercasing, branches grouped by root.
- [CRM import](examples/crm-import.php): phones typed in many ways normalized to E.164 to find duplicates.
- [Financial data: Pix payout](examples/pix-payout.php): key identification, ambiguity resolved by the user.

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\BrazilianData\Cnpj;
use GouveaTech\BrazilianData\Cpf;

// Store canonical values (CHAR(11) for CPF, CHAR(14) for CNPJ, never an integer column).
$document = '12.ABC.345/01DE-35';
$canonical = Cpf::tryParse($document)?->value() ?? Cnpj::tryParse($document)?->value();
echo $canonical ?? 'invalid', "\n";
```

```text
12ABC34501DE35
```

## Limitations

- CPF and CNPJ: mathematical validation only; no query to the Receita Federal. The CPF algorithm
  is not published in a current official text (see [docs/REFERENCES.md](docs/REFERENCES.md)).
- CNPJ: the official check digits cannot detect substitutions between characters whose values
  differ by a multiple of 11 (`1`/`G`, for example).
- CEP: structure only; no address lookup.
- Phones: Brazilian numbers only; non-geographic numbers (0800, 0300, 0500, 0900), service
  numbers (190...), SCM numbers starting with 6, 9-digit numbers starting with 7, satellite
  numbers and extensions are not supported in 0.2. The area code list follows Anatel's data of
  2026-12-14 and will need an update if Anatel changes it.
- Pix: structural only; no DICT query. The e-mail rule is exactly the DICT API expression, which
  also accepts single-label domains.

## Security and privacy

The library runs locally and keeps no state: no network access, no files, no telemetry, no
logging, no cadastral lookup. Inputs are bounded before they are scanned and every regular
expression is linear on the bounded input. Public methods mark their input with
`#[\SensitiveParameter]`, so PHP 8.2+ hides it in stack traces. Exception messages never contain
the input. The tests use synthetic numbers and official vectors only. See [SECURITY.md](SECURITY.md).

## Official references

The normative sources, with versions and consultation dates, are in
[docs/REFERENCES.md](docs/REFERENCES.md): Receita Federal and Serpro (CNPJ alfanumérico), Banco
Central (Manual Operacional do DICT 8.5 and DICT API), Anatel (PGCN, Resolutions 749/2022 and
777/2025) and Correios (CEP).

## License

Version 0.3.0 is source-available under the MIT License, Commons Clause 1.0 and GouveaTech Commercial Integration and Attribution Addendum 1.0. It permits free use, study, modification, redistribution and integration into commercial software and paid SaaS products with substantial independent functionality, including where the package contributes substantially to product value. Selling or hosting the Software itself, or a substantially equivalent renamed or mechanically modified package, remains restricted. Preserve original notices and identify authorship accurately. The published v0.2.0 release remains under its original terms. This is not an OSI-approved Open Source license. See [LICENSE](LICENSE).
