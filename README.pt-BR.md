# GouveaTech Brazilian Data

[![CI](https://github.com/gouveatech/brazilian-data/actions/workflows/ci.yml/badge.svg)](https://github.com/gouveatech/brazilian-data/actions/workflows/ci.yml)
[![Licença: source-available](https://img.shields.io/badge/license-source--available-orange.svg)](LICENSE)

Biblioteca PHP para validar, normalizar e formatar dados brasileiros: CPF, CNPJ numérico e alfanumérico, CEP, telefones e chaves Pix. Nenhuma dependência em tempo de execução.

[Read in English](README.md)

- PHP 8.1 a 8.5. Nenhuma dependência em tempo de execução e nenhuma extensão além do núcleo do PHP (PCRE).
- **CNPJ alfanumérico** (Receita Federal, julho de 2026) e CNPJ numérico tradicional no mesmo componente.
- Offline e determinística: sem requisição HTTP, sem banco de dados, sem telemetria, sem log, sem depender do locale.
- Entrada estrita: só formatos documentados são aceitos; nada é removido em silêncio para transformar um valor inválido em válido.
- Identificação de chaves Pix que informa ambiguidade em vez de adivinhar.
- Mensagens de erro nunca contêm o documento, o telefone ou a chave verificada.

> **Situação:** a série 0.3.x é a atual estável. O pacote continua pré-1.0, então uma futura versão minor poderá mudar a API.

> **Válido não é cadastrado.** CPF ou CNPJ aprovado é apenas matematicamente válido; CEP ou telefone aprovado é apenas estruturalmente válido; chave Pix aprovada apenas tem o formato correto. Nada disso comprova que o documento está inscrito ou regular na Receita Federal, que o endereço existe, que o telefone está ativo (ou tem WhatsApp), nem que a chave Pix existe ou pertence a alguém. Esta biblioteca não é produto oficial da Receita Federal, do Ministério da Fazenda, dos Correios, da Anatel nem do Banco Central do Brasil.

## Instalação

```bash
composer require gouveatech/brazilian-data
```

Até a versão 0.1.0 o pacote se chamava `gouveatech/brazil`, com o namespace `GouveaTech\Brazil`.
Para migrar, exija `gouveatech/brazilian-data`, remova `gouveatech/brazil`, troque o namespace por
`GouveaTech\BrazilianData` e `BrazilException` por `BrazilianDataException`. Nada mais mudou;
veja o [changelog](CHANGELOG.md).

O cadastro `gouveatech/brazil` foi removido do Packagist e não pode mais ser instalado.
O Packagist ainda lista a 0.1.0 em `gouveatech/brazilian-data`, mas essa tag entrega o namespace
antigo `GouveaTech\Brazil`, então exija `^0.2`.

## Início rápido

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

## O que "válido" significa

| Componente | Verifica | Não verifica |
|---|---|---|
| `Cpf` | estrutura, dígitos verificadores, sequências repetidas | inscrição e situação na Receita Federal |
| `Cnpj` | estrutura (numérica ou alfanumérica), dígitos verificadores | inscrição, situação, matriz ou filial |
| `Cep` | estrutura (8 dígitos) | existência do endereço (nenhuma consulta a ViaCEP ou Correios) |
| `Phone` | DDD em uso, faixa de fixo ou celular | se o número está ativo, operadora, WhatsApp |
| `PixKey` | tipo e formato como o DICT armazena, DVs das chaves CPF e CNPJ | existência, titularidade ou disponibilidade no DICT |

## API

Todos os componentes (`Cpf`, `Cnpj`, `Cep`, `Phone`, `PixKey`) têm os mesmos métodos estáticos:

| Método | Retorna | Com entrada inválida |
|---|---|---|
| `validate($input)` | `ValidationResult`: `isValid()`, `value()` (canônico), `reason()`, `message()` | nunca lança exceção |
| `isValid($input)` | `bool` | `false` |
| `parse($input)` | objeto de valor imutável | lança `Invalid…Exception` |
| `tryParse($input)` | o objeto de valor ou `null` | `null` |
| `normalize($input)` | a forma canônica (o que armazenar) | lança exceção |
| `format($input)` | a forma de apresentação (o que exibir); não existe em `PixKey` | lança exceção |

Os métodos de `Cnpj` recebem também `bool $acceptLowercase = false`; os de `PixKey`, um
`?PixKeyType $type` opcional. Os objetos de valor são finais e imutáveis, criados apenas por esses
métodos, e oferecem `value()`, `formatted()`, `equals()` e `__toString()` (a forma canônica), além
de métodos próprios de cada componente.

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
var_dump(Cpf::tryParse('não é CPF'));
```

```text
bool(false)
invalid_check_digits
The check digits are not valid.
12345678909 123.456.789-09
NULL
```

## CPF

Entrada aceita: **11 dígitos** ou a **máscara completa** `000.000.000-00`, com espaços opcionais
em volta. Forma canônica: 11 dígitos, zeros à esquerda preservados. Apresentação: `000.000.000-00`.

Os dígitos verificadores usam módulo 11 (pesos 10 a 2 e depois 11 a 2; resto 0 ou 1 dá 0). As dez
sequências de um mesmo dígito (`000.000.000-00` a `999.999.999-99`) satisfazem o algoritmo e são
recusadas com `Reason::RepeatedDigits`. Máscaras parciais (`123.456.78909`), outros separadores e
qualquer outra forma são recusados: a biblioteca nunca remove caracteres para encaixar a entrada.

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\BrazilianData\Cpf;

foreach (['00000000191', '000.000.001-91', '111.111.111-11', '123.456.78909', '123 456 789 09', '191'] as $input) {
    $result = Cpf::validate($input);
    echo str_pad($input, 16), $result->isValid() ? 'válido ' . Cpf::format($input) : $result->reason()->value, "\n";
}
```

```text
00000000191     válido 000.000.001-91
000.000.001-91  válido 000.000.001-91
111.111.111-11  repeated_digits
123.456.78909   invalid_format
123 456 789 09  invalid_format
191             invalid_format
```

## CNPJ numérico e alfanumérico

Um único componente valida os dois. O CNPJ tem 14 posições: 12 caracteres alfanuméricos (dígitos
`0`-`9` e letras maiúsculas `A`-`Z`: a raiz nas posições 1-8 e a ordem nas posições 9-12) seguidos
de **2 dígitos verificadores numéricos**. Conforme a Receita Federal, cada caractere vale o
**código ASCII menos 48** (`0`-`9` = 0-9, `A` = 17 ... `Z` = 42) e os DVs usam módulo 11 com pesos
2 a 9 da direita para a esquerda, recomeçando após o oitavo caractere. O CNPJ numérico é apenas o
caso sem letras: todo CNPJ existente continua válido, com os mesmos dígitos.

Entrada aceita: **14 caracteres** ou a **máscara completa** `XX.XXX.XXX/XXXX-XX` (a mesma para os
dois tipos), com espaços opcionais em volta. Forma canônica: 14 caracteres, maiúsculos, zeros à
esquerda preservados. CNPJ é texto, nunca inteiro.

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\BrazilianData\Cnpj;

// Exemplo oficial da Receita Federal (FAQ, pergunta 14).
$cnpj = Cnpj::parse('12.ABC.345/01DE-35');
echo $cnpj->value(), "\n";
echo $cnpj->formatted(), "\n";
echo $cnpj->root(), ' ', $cnpj->order(), ' ', $cnpj->checkDigits(), "\n";
var_dump($cnpj->isAlphanumeric());

// CNPJs numéricos não mudam, inclusive com zeros à esquerda.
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

**Letras minúsculas** são recusadas por padrão (`Reason::LowercaseNotAllowed`), para que nenhum
valor seja alterado sem pedido de quem chama. Use `acceptLowercase: true` para converter
explicitamente `a`-`z` (ASCII) em maiúsculas:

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

Letras são recusadas nas posições dos DVs; letras acentuadas, letras semelhantes de outros
alfabetos (o A cirílico, U+0410, acima), caracteres de largura total e símbolos são recusados antes
de qualquer cálculo. `00.000.000/0000-00`, única sequência repetida que satisfaz os DVs, é recusada
como valor de preenchimento.

Dois fatos sobre o algoritmo oficial:

- Caracteres cujos valores diferem por múltiplo de 11 têm o mesmo efeito no módulo 11 (por exemplo
  `1` = 1 e `G` = 23); trocar um pelo outro mantém os DVs. Toda troca de dígito por dígito é
  detectada.
- O FAQ da Receita Federal (pergunta 23) imprime o exemplo `AA345678/0003-29`; o algoritmo
  publicado dá `86` para essa base. A biblioteca segue o algoritmo. Veja
  [docs/REFERENCES.md](docs/REFERENCES.md).

## CEP

Entrada aceita: **8 dígitos** ou `00000-000`, com espaços opcionais em volta. Forma canônica: 8
dígitos, zeros à esquerda preservados. Apresentação: `00000-000`. A notação antiga com ponto
(`01.310-100`) e outros separadores são recusados. A biblioteca nunca consulta o CEP: busca de
endereço está fora do escopo.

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

## Telefones

Telefones fixos e celulares brasileiros **com DDD**, conforme o plano de numeração da Anatel:

- DDD: um dos **67 Códigos Nacionais em uso** (`Phone::areaCodes()`);
- fixo (STFC): 8 dígitos iniciados por **2, 3, 4 ou 5**;
- celular (SMP): 9 dígitos iniciados por **9 ou 8**.

Entrada aceita: `+55` opcional (seguido ou não de um espaço), o DDD (com ou sem parênteses) e o
número; espaços ou hífens simples podem separar grupos de dígitos. Forma canônica: **E.164**
(`+5519999998888`). Apresentação: `(19) 3333-4444` e `(19) 99999-8888`.

| Entrada | Resultado |
|---|---|
| `(19) 99999-8888`, `19 99999-8888`, `19999998888`, `+55 19 99999-8888`, `+5519999998888` | válido |
| espaços, hífens, parênteses em volta do DDD | aceitos como separadores |
| `99999-8888` (sem DDD) | `missing_area_code`: o DDD nunca é presumido |
| `019 3333-4444`, `0 21 19 99999-8888` (prefixo nacional, código de operadora), `00 55 …` | `unsupported_number`: código de operadora nunca vira parte do número |
| `5519999998888` (55 sem `+`) | `invalid_format` |
| `+1 202 555 0100` (outro país) | `unsupported_country` |
| `0800 123 4567`, `0300…`, `0500…`, `0900…`, `190` | `unsupported_number` (não geográficos e serviços de utilidade pública ficam fora da 0.2) |
| `… ramal 21`, `… x21`, `;ext=21`, `#21` (ramais), letras, pontos | `invalid_character` |
| `19 9999-8888` (celular antigo de 8 dígitos) | `invalid_subscriber_number` |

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

A Anatel muda as faixas em 01/03/2027 (Resolução 777/2025): hoje também estão destinados os
códigos de 8 dígitos iniciados por `6` e os de 9 dígitos iniciados por `7`; depois dessa data o
`6` passa ao SCM (voz da banda larga fixa) e o `7` vira reserva. Para dar a mesma resposta antes e
depois, a biblioteca aceita só as faixas que os dois textos destinam a fixo e celular (2-5 e 8-9) e
recusa as demais com `invalid_subscriber_number`.

## Chaves Pix

Identificação e validação estrutural dos cinco tipos de chave do DICT, no formato em que o DICT as
armazena (Manual Operacional do DICT 8.5):

| Tipo (`PixKeyType`) | Forma canônica | Regras |
|---|---|---|
| `Cpf` (`CPF`) | 11 dígitos | regras do CPF acima; a máscara é aceita e removida |
| `Cnpj` (`CNPJ`) | 14 caracteres | regras do CNPJ acima, **numérico ou alfanumérico**; minúsculas recusadas |
| `Phone` (`PHONE`) | `+5519999998888` | **celular** brasileiro; fixo é recusado (`not_mobile`) |
| `Email` (`EMAIL`) | minúsculas | no máximo **77** caracteres, expressão regular da API do DICT; maiúsculas ASCII viram minúsculas |
| `Evp` (`EVP`) | `f47ac10b-58cc-4372-a567-0e02b2c3d479` | UUID 8-4-4-4-12 com variante RFC 4122 e versão 1-8; hexadecimal maiúsculo vira minúsculo; chaves `{}`, `urn:uuid:` e ausência de hífens são recusados |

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

**CNPJ alfanumérico como chave Pix.** Desde a revisão 8.4 do Manual do DICT (01/07/2026), o DICT
armazena a chave CNPJ "em formato alfanumérico, com 14 caracteres", e o FAQ da Receita Federal
(pergunta 46) confirma que o CNPJ alfanumérico pode ser chave Pix. A biblioteca, portanto, o aceita.
As duas validações continuam separadas no código: a chave CNPJ precisa passar por todas as regras
de `Cnpj` e, depois, pela regra do Pix (forma canônica sem pontuação). A especificação antiga da
API do DICT no GitHub, marcada como obsoleta pelo Banco Central, ainda mostra uma expressão de CNPJ
só numérica.

### Política de ambiguidade

`PixKey::identify()` devolve **todos os tipos dos quais a entrada é chave válida** e nunca escolhe
um em silêncio. A entrada só é testada nos tipos que sua forma escrita permite: `@` indica e-mail,
`+` inicial indica telefone, o formato de UUID indica EVP, as máscaras de CPF ou CNPJ indicam o
documento, telefone escrito com parênteses ou separadores indica telefone. **Onze dígitos puros**
podem ser um CPF ou um celular digitado sem `+55`: quando as duas leituras são válidas, o
resultado é ambíguo.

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

// O tipo escolhido pelo usuário resolve, assim como uma forma escrita sem ambiguidade.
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

`19999998888` é identificado como telefone porque seus DVs de CPF estão errados; onze dígitos que
não são válidos em nenhuma leitura dão `unknown_type`. Com tipo informado
(`PixKey::parse($input, PixKeyType::Cpf)`), a entrada é verificada só naquele tipo. A biblioteca
nunca consulta o DICT, nunca cria nem registra chaves e nunca faz pagamentos.

## Normalização

Toda entrada passa primeiro pelas mesmas verificações, nesta ordem:

1. Maior que o limite do componente (32 caracteres; 40 para telefones; 77 para chaves e-mail; 256
   bytes para qualquer entrada): `too_long`, antes de a entrada ser percorrida.
2. Qualquer byte fora do ASCII imprimível: `invalid_character`. Isso inclui NUL, caracteres de
   controle (tabulação e quebras de linha), DEL, UTF-8 inválido, caracteres invisíveis (espaço de
   largura zero, BOM, marcas bidirecionais), espaço não separável e outros espaços Unicode, letras
   acentuadas, dígitos de largura total e letras semelhantes de outros alfabetos.
3. Os espaços ASCII em volta do valor são removidos. Nada mais é removido.
4. Só os formatos documentados do componente são aceitos.

As únicas outras transformações são as documentadas: remover as máscaras de CPF, CNPJ e CEP;
converter o CNPJ para maiúsculas quando `acceptLowercase` é verdadeiro; converter para minúsculas
as letras ASCII de chaves e-mail e EVP; ler separadores e `+55` de telefones. Não há conversão para
inteiro ou float, nem dependência do locale do processo (`setlocale()`), e zeros à esquerda são
sempre preservados.

| Componente | Canônico (armazenar) | Apresentação (exibir) |
|---|---|---|
| CPF | `12345678909` | `123.456.789-09` |
| CNPJ | `12ABC34501DE35` | `12.ABC.345/01DE-35` |
| CEP | `01310100` | `01310-100` |
| Telefone | `+5519999998888` | `(19) 99999-8888` |
| Chave Pix | formato do DICT | a forma canônica |

## Exceções e motivos

`parse()`, `normalize()` e `format()` lançam `InvalidCpfException`, `InvalidCnpjException`,
`InvalidCepException`, `InvalidPhoneException` ou `InvalidPixKeyException`; chave Pix ambígua lança
`AmbiguousPixKeyException` (subclasse de `InvalidPixKeyException`, com `types()`). Todas estendem
`InvalidValueException`, que estende `\InvalidArgumentException` e implementa `BrazilianDataException`.
`reason()` devolve um `Reason`; a mensagem é genérica, em inglês (`Invalid CPF: The check digits
are not valid.`), e **nunca contém a entrada**. `validate()`, `isValid()`, `tryParse()` e
`identify()` nunca lançam exceção.

Cada `Reason` tem um valor textual estável e pertence a um `ErrorKind`:

| Tipo | Motivos | Significado |
|---|---|---|
| `normalization` | `empty`, `too_long`, `invalid_character`, `lowercase_not_allowed` | falha de normalização: a entrada não pôde ser reduzida à forma canônica |
| `invalid` | `invalid_format`, `invalid_check_digits`, `repeated_digits`, `missing_area_code`, `invalid_area_code`, `invalid_subscriber_number`, `not_mobile` | entrada inválida: forma aceita, mas valor inválido |
| `unsupported` | `unsupported_number`, `unsupported_country`, `unknown_type` | tipo não suportado: valor fora do escopo da biblioteca |
| `ambiguous` | `ambiguous` | formato ambíguo: válido de mais de um jeito; a biblioteca não escolhe |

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

## Casos de uso

Exemplos executáveis, com a saída esperada, em [examples/](examples/):

- [Formulário de cadastro](examples/registration-form.php): CPF, celular e CEP com um código de erro estável por campo.
- [Checkout de e-commerce](examples/checkout.php): documento do comprador como CPF ou CNPJ (numérico ou alfanumérico), CEP de entrega.
- [Cadastro de fornecedores em ERP](examples/supplier-registration.php): CNPJs vindos de planilhas, conversão explícita para maiúsculas, filiais agrupadas pela raiz.
- [Importação de CRM](examples/crm-import.php): telefones digitados de vários jeitos normalizados em E.164 para achar duplicados.
- [Dados financeiros: pagamento via Pix](examples/pix-payout.php): identificação da chave e ambiguidade resolvida pelo usuário.

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\BrazilianData\Cnpj;
use GouveaTech\BrazilianData\Cpf;

// Armazene a forma canônica (CHAR(11) para CPF, CHAR(14) para CNPJ, nunca coluna inteira).
$document = '12.ABC.345/01DE-35';
$canonical = Cpf::tryParse($document)?->value() ?? Cnpj::tryParse($document)?->value();
echo $canonical ?? 'inválido', "\n";
```

```text
12ABC34501DE35
```

## Limitações

- CPF e CNPJ: validação apenas matemática; nenhuma consulta à Receita Federal. O algoritmo do CPF
  não está publicado em texto oficial vigente (veja [docs/REFERENCES.md](docs/REFERENCES.md)).
- CNPJ: os DVs oficiais não detectam trocas entre caracteres cujos valores diferem por múltiplo de
  11 (`1`/`G`, por exemplo).
- CEP: só estrutura; nenhuma busca de endereço.
- Telefones: só números brasileiros; números não geográficos (0800, 0300, 0500, 0900), serviços de
  utilidade pública (190...), números do SCM iniciados por 6, números de 9 dígitos iniciados por 7,
  números por satélite e ramais não são suportados na 0.2. A lista de DDDs segue os dados da Anatel
  de 14/12/2026 e precisará de atualização se a Anatel a alterar.
- Pix: só estrutura; nenhuma consulta ao DICT. A regra de e-mail é exatamente a expressão da API do
  DICT, que também aceita domínio sem ponto.

## Segurança e privacidade

A biblioteca roda localmente e não guarda estado: sem acesso à rede, sem arquivos, sem telemetria,
sem log, sem consulta cadastral. As entradas são limitadas antes de serem percorridas, e toda
expressão regular é linear sobre a entrada limitada. Os métodos públicos marcam a entrada com
`#[\SensitiveParameter]`, e o PHP 8.2+ a oculta nos stack traces. Mensagens de exceção nunca contêm
a entrada. Os testes usam apenas números sintéticos e vetores oficiais. Veja [SECURITY.md](SECURITY.md).

## Referências oficiais

As fontes normativas, com versões e datas de consulta, estão em
[docs/REFERENCES.md](docs/REFERENCES.md): Receita Federal e Serpro (CNPJ alfanumérico), Banco
Central (Manual Operacional do DICT 8.5 e API do DICT), Anatel (PGCN, Resoluções 749/2022 e
777/2025) e Correios (CEP).

## Licença

O release 0.3.0 é source-available sob a licença MIT, a Commons Clause 1.0 e o adendo GouveaTech de integração comercial e atribuição 1.0. Permite uso, estudo, modificação, redistribuição gratuita e integração em software comercial e SaaS pago com funcionalidade independente substancial, inclusive quando a biblioteca contribui substancialmente para o valor do produto. Continua restrita a venda ou hospedagem da própria biblioteca ou de pacote renomeado ou alterado superficialmente que seja essencialmente equivalente. Preserve os avisos originais e identifique corretamente a autoria. O release v0.2.0 continua sob os termos originais. Esta não é uma licença Open Source aprovada pela OSI. Consulte [LICENSE](LICENSE).
