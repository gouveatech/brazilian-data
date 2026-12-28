# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project follows
[Semantic Versioning](https://semver.org/). Before 1.0, a minor version may change the API.

## 0.3.2 - 2026-12-28

- `LICENSE` now names this release among the versions it applies to. The license terms are unchanged.
- PHP code, APIs and behavior are unchanged.

## 0.3.1 - 2026-12-28

- Correct the English and Portuguese README release status and license badges for the source-available 0.3 series.

## 0.3.0 - 2026-12-27

- Apply the approved GouveaTech source-available license terms. The published v0.2.0 release remains under its original terms.
- No PHP API or runtime requirements changed.

## [0.2.0] - 2026-12-16

The library is renamed **GouveaTech Brazilian Data**. Validation rules, algorithms and results
are unchanged.

### Changed

- **Breaking:** the Composer package is now `gouveatech/brazilian-data` (was `gouveatech/brazil`).
- **Breaking:** the namespace is now `GouveaTech\BrazilianData` (was `GouveaTech\Brazil`).
- **Breaking:** the exception interface `BrazilException` is now `BrazilianDataException`.
- The repository moved to https://github.com/gouveatech/brazilian-data; the old address
  redirects. Tag `v0.1.0` is kept. The `gouveatech/brazil` entry was later removed from
  Packagist.

### Migration

Require `gouveatech/brazilian-data`, remove `gouveatech/brazil`, then replace
`GouveaTech\Brazil\` with `GouveaTech\BrazilianData\` and `BrazilException` with
`BrazilianDataException`.

## [0.1.0] - 2026-12-16

First public pre-release, published as `gouveatech/brazil` (namespace `GouveaTech\Brazil`).

### Added

- `Cpf`: structure, check digits (module 11), repeated-digit placeholders refused, canonical
  11 digits and `000.000.000-00` presentation.
- `Cnpj`: numeric and **alphanumeric** CNPJ in one component, following the Receita Federal
  (IN RFB 2.229/2024): 12 characters `0`-`9`/`A`-`Z`, 2 numeric check digits, ASCII − 48
  conversion, module 11 with weights 2 to 9. Lowercase only with `acceptLowercase: true`.
  `root()`, `order()`, `checkDigits()`, `isAlphanumeric()`.
- `Cep`: structural validation, canonical 8 digits and `00000-000` presentation; no lookup.
- `Phone`: Brazilian landlines (8 digits, 2-5) and mobile numbers (9 digits, 8-9) with one of
  the 67 area codes of Anatel's PGCN; E.164 canonical form, national and international
  presentation; `PhoneType`.
- `PixKey`: identification and structural validation of the five DICT key types (CPF, CNPJ
  including alphanumeric, mobile phone, e-mail, EVP) in the DICT storage format; explicit
  ambiguity (`PixKeyIdentification`, `AmbiguousPixKeyException`) instead of guessing; `PixKeyType`.
- The same API on every component: `validate()`, `isValid()`, `parse()`, `tryParse()`,
  `normalize()`, `format()`; immutable value objects; `ValidationResult`.
- `Reason` codes grouped by `ErrorKind` (normalization, invalid, unsupported, ambiguous) and
  specific exceptions implementing `BrazilException`.
- Official references with consultation dates in `docs/REFERENCES.md`.

### Security

- Inputs are bounded before they are scanned; any byte outside printable ASCII (control
  characters, NUL, invisible and lookalike Unicode characters) is refused; only surrounding
  spaces are removed.
- No network, file system, logging, telemetry or global state; no locale dependence.
- Exception messages never contain the input; public methods mark it `#[\SensitiveParameter]`.

[0.2.0]: https://github.com/gouveatech/brazilian-data/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/gouveatech/brazilian-data/releases/tag/v0.1.0
