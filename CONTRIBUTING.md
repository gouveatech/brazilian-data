# Contributing

Thank you for helping improve GouveaTech Brazilian Data. Issues and pull requests are welcome, in English or Portuguese.

## Ground rules

- **No runtime dependencies.** The library must keep running on the PHP core alone (8.1+), without ctype, mbstring, intl or iconv.
- **Official sources first.** A validation rule must come from an official source (Receita Federal, Ministério da Fazenda, Correios, Anatel, Banco Central). Cite it in `docs/REFERENCES.md` with the version and the date you consulted it. Do not invent rules, and do not copy code from other libraries, whatever their license.
- **Structural is not cadastral.** The library never queries external services, and the documentation must never suggest that a valid value is registered, active or owned by someone.
- **No silent fixes.** Only the transformations documented in the README are allowed. Never strip arbitrary characters to make an input valid.
- **Privacy.** Messages never contain the input. No logging, no telemetry.
- **Synthetic data only.** Tests and examples use official vectors or numbers whose check digits were computed from arbitrary bases. Never use real people's or companies' documents, phone numbers or Pix keys, and never add code that generates lists of documents.

## Development

```bash
composer install
composer test       # PHPUnit, including every README snippet and examples/ file
composer analyse    # PHPStan, level max, no baseline
php tests/run-examples.php
```

Every PHP block in the READMEs that starts with `<?php` is executed by `tests/DocumentationTest.php`, and its output must match the `text` block right after it. Update both READMEs together.

When a test needs special characters (non-breaking spaces, zero-width characters, lookalike letters, invalid UTF-8), write them as escapes in the test source (`"\u{00A0}"`, `"\xC3\x28"`). Never paste the raw character.

## Pull requests

1. Add a test for every behavior change. A bug fix starts with a test that fails without it.
2. Run `composer test` and `composer analyse`.
3. Update `README.md`, `README.pt-BR.md` and, for rule changes, `docs/REFERENCES.md`.
4. Add a line to `CHANGELOG.md`.

By contributing, you agree that your contributions are licensed under the MIT License of this project.
