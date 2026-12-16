# Official references

All sources were consulted on **2026-12-16**. The library is not an official product of any of
these institutions, and nothing in it is endorsed by them.

[Leia em português](#referências-oficiais-pt-br) (resumo abaixo).

## CPF

| Item | Source |
|---|---|
| Structure (11 digits, the last two are check digits) | Banco Central do Brasil, *Manual Operacional do DICT*, version 8.5, section 1 ("O CPF será utilizado com 11 números, incluindo os dígitos verificadores") |
| Check digit algorithm (module 11, weights 10 to 2 and 11 to 2, remainder 0 or 1 gives 0) | **No current official publication of the CPF algorithm was found** on gov.br, receita.fazenda.gov.br or serpro.gov.br. The library uses the long-established public module 11 algorithm, which is the same rule the Receita Federal publishes for the CNPJ (see below), and tests it against an independent implementation. |
| Repeated sequences (000.000.000-00 to 999.999.999-99) | They satisfy the algorithm and are refused as placeholders. This is a library policy, required by the project specification, not a rule quoted from a normative text. |

## CNPJ, numeric and alphanumeric

| Item | Source |
|---|---|
| Alphanumeric format (12 characters 0-9 and A-Z, then 2 numeric check digits), mask `XX.XXX.XXX/XXXX-DV`, conversion *ASCII code minus 48*, module 11, worked example `12.ABC.345/01DE-35` | Receita Federal, *Perguntas e Respostas - CNPJ Alfanumérico*, questions 2, 14 and 21. https://www.gov.br/receitafederal/pt-br/centrais-de-conteudo/publicacoes/perguntas-e-respostas/cnpj/cnpj-alfanumerico.pdf |
| Weights 2 to 9 from right to left, restarting after the eighth character; remainder 0 or 1 gives 0; second digit over the 12 characters plus the first digit | Serpro, *Cálculo dos dígitos verificadores de CNPJ alfanumérico*, sections 1.1 and 1.2. https://serpro.gov.br/menu/noticias/videos/calculodvcnpjalfanaumerico.pdf |
| Legal basis and schedule (July 2026; numeric CNPJs stay valid; both formats coexist) | IN RFB nº 2.119/2022 as amended by IN RFB nº 2.229/2024 (FAQ questions 4, 6, 7, 15 and 26); Serpro news of 2024-10-21: https://serpro.gov.br/menu/noticias/noticias-2024/cnpj-alfanumerico |
| Root and order number may each be numeric or alphanumeric; "0001" is not a permanent head-office mark | FAQ questions 23 and 25 |
| All letters must be accepted; forbidden letter combinations are controlled internally by the Receita Federal | FAQ questions 38 and 45 |

Official vectors used by the tests: `12.ABC.345/01DE-35` (FAQ question 14 and Serpro, with the
weighted sums 459 and 424), `12.345.678/0001-95` (question 17), `AA345678/000A-29` and
`12.345.678/000A-08` (question 23).

**Discrepancy found in the official FAQ:** question 23 prints Ex1 as `AA345678/0003-29`.
Module 11, as published in question 14 and by Serpro, gives `86` for `AA3456780003`, not `29`
(the `29` belongs to Ex2, `AA345678/000A-29`). The library follows the published algorithm and
refuses `AA345678000329`; the tests record this.

**Property of the official algorithm:** characters whose values (ASCII − 48) differ by a
multiple of 11 have the same effect on module 11 (for example `1` = 1 and `G` = 23). Such a
substitution keeps the check digits, so `G2ABC34501DE35` is as valid as `12ABC34501DE35`. Every
digit-for-digit substitution is detected.

## CEP

| Item | Source |
|---|---|
| Eight digits; region, sub-region, sector, subsector, subsector divider and a three-digit suffix after the hyphen | Correios, *Tudo sobre CEP*. https://www.correios.com.br/enviar/precisa-de-ajuda/tudo-sobre-cep |

The page does not define a range of valid CEPs, so the library checks structure only.

## Phone numbers

| Item | Source |
|---|---|
| 67 area codes (Códigos Nacionais) in use | Anatel, *Plano Geral de Códigos Nacionais*, open data file `pgcn/Codigos_Nacionais.csv` (generated on 2026-12-14; 5,571 municipalities marked `VIGENTE`, 67 distinct codes). https://www.anatel.gov.br/dadosabertos/paineis_de_dados/areastarifarias/pgcn.zip, listed at https://informacoes.anatel.gov.br/paineis/ |
| Code formats: area code with 2 digits; user access codes with 8 digits (fixed) or 9 digits (mobile); national prefix `0`; carrier selection code with 2 digits; international calls `55` + area code + number; service numbers `1N2N1`; non-geographic numbers `300`, `303`, `500`, `800`, `900` | Anatel Resolution nº 749/2022, *Regulamento de Numeração dos Serviços de Telecomunicações*, articles 10 to 18 and 22 to 29 (consolidated text). https://informacoes.anatel.gov.br/legislacao/resolucoes/2022/1641-resolucao-749 |
| First digit of 8-digit codes: `2` to `6` (STFC and SCM) today; `2` to `5` (STFC) from 2027-03-01 | Resolution 749/2022, art. 11, and Resolution nº 777/2025, art. 21 (in force on 2027-03-01, Acórdão nº 202/2025). https://informacoes.anatel.gov.br/legislacao/resolucoes/2025/2022-resolucao-777 |
| First digit of 9-digit codes: `7`, `8` and `9` (SMP) today; `6` (SCM) and `8`, `9` (SMP) from 2027-03-01; `700` is satellite | Resolution 749/2022, art. 12, and Resolution 777/2025, art. 22 |

To give the same answer before and after 2027-03-01, the library accepts only what both texts
assign to the same service: **landlines start with 2 to 5, mobile numbers start with 8 or 9**.
Numbers starting with 6 (SCM) and 9-digit numbers starting with 7 are refused and documented as
limitations.

## Pix keys

| Item | Source |
|---|---|
| Storage format of each key type: mobile phone in E.164; e-mail up to 77 characters, validated by the regular expression of the DICT API; CPF with 11 digits; **CNPJ in alphanumeric format with 14 characters**, both without dots or hyphens; random key as a UUID (RFC 4122) generated by the DICT | Banco Central do Brasil, *Manual Operacional do DICT*, version 8.5, section 1; revision 8.4 (dated 2026-07-01): "Alteração do formato da chave CNPJ para padrão alfanumérico". https://www.bcb.gov.br/content/estabilidadefinanceira/pix/Regulamento_Pix/X_ManualOperacionaldoDICT.pdf |
| Regular expressions (e-mail, EVP, phone), "e-mail deve possuir no máximo 77 caracteres e deve ser em minúsculo" | DICT API specification 1.8.0, tag *Key*. https://github.com/bacen/pix-dict-api (marked obsolete by the Banco Central; the CNPJ expression there is still numeric-only, superseded by manual 8.5) |
| CNPJ alphanumeric as a Pix key | Receita Federal FAQ, question 46: companies with an alphanumeric CNPJ may use it as a Pix key |

---

## Referências oficiais (pt-BR)

Consultadas em **16/12/2026**. A biblioteca não é produto oficial da Receita Federal, do
Ministério da Fazenda, dos Correios, da Anatel nem do Banco Central.

- **CPF:** estrutura de 11 dígitos (Manual do DICT 8.5). Não foi encontrada publicação oficial
  vigente do algoritmo dos dígitos do CPF; usa-se o módulo 11 público e consolidado (pesos 10 a 2
  e 11 a 2), a mesma regra publicada pela Receita para o CNPJ. Sequências repetidas são recusadas
  por política da biblioteca.
- **CNPJ alfanumérico:** FAQ da Receita Federal (perguntas 2, 14, 21, 23, 25, 38, 45, 46) e
  documento do Serpro sobre o cálculo dos DVs; IN RFB 2.119/2022 alterada pela IN RFB 2.229/2024.
  O exemplo Ex1 da pergunta 23 (`AA345678/0003-29`) não confere com o algoritmo publicado (o DV
  correto é 86).
- **CEP:** página *Tudo sobre CEP* dos Correios; validação apenas estrutural.
- **Telefones:** PGCN da Anatel (dados abertos de 14/12/2026, 67 códigos), Resolução 749/2022
  (arts. 10 a 18 e 22 a 29) e Resolução 777/2025 (arts. 21 e 22, vigentes em 01/03/2027). A
  biblioteca aceita fixos iniciados por 2 a 5 e móveis iniciados por 8 ou 9, válidos nas duas
  redações.
- **Pix:** Manual Operacional do DICT 8.5 (seção 1; revisão 8.4 de 01/07/2026 adota o CNPJ
  alfanumérico como chave) e especificação da API do DICT 1.8.0.
