# Security Policy

## Supported versions

| Version | Supported |
|---|---|
| 0.2.x (`gouveatech/brazilian-data`) | yes |
| 0.1.x (`gouveatech/brazil`, renamed) | no: upgrade to 0.2 |

## Reporting a vulnerability

Please **do not** open a public issue for security problems. Report them privately through **GitHub Security Advisories**: on the repository page, open the "Security" tab and choose "Report a vulnerability".

Please include the library version, the PHP version and a minimal **synthetic** input that reproduces the problem. Do not send real CPFs, CNPJs, phone numbers, Pix keys or any other personal data.

We aim to acknowledge reports within 5 business days.

## Scope

Of special interest:

- **Wrong verdicts:** an input accepted although the README says it is refused (lookalike or invisible characters, a lowercase CNPJ without `acceptLowercase`, letters in check digit positions, a landline accepted as a Pix phone key), or a valid value refused.
- **Silent changes:** a canonical value that differs from the input in a way the README does not document.
- **Exceptions from data:** any input that makes `validate()`, `isValid()`, `tryParse()` or `identify()` throw, emit a warning or crash.
- **Resource exhaustion:** an input that makes a check use time or memory beyond the bounded, linear behavior documented in the README.
- **Data exposure:** an exception message, result or string representation of an error that reveals the input.

Out of scope, by design: the library validates structure and check digits, not registration. A valid CPF or CNPJ may not be registered or regular, a valid CEP may not exist, a valid phone may not be in service and a valid Pix key may not exist in the DICT. See "What valid means" in the README.
