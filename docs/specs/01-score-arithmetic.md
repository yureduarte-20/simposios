# 01 — Aritmética de Notas com `Brick\Math\BigDecimal`

## Objetivo
Padronizar toda representação e aritmética de notas e limites (`max_score`, `score`, `total_score`, médias) utilizando diretamente **`Brick\Math\BigDecimal`** (`brick/math`) com escala fixa de 2 casas decimais, eliminando imprecisão de `float` em somas, médias e comparações com o teto de `10.00` (**RNF04**, base de **RN01**, **RN02** e **RN06**), sem criar value object wrapper redundante.

## Dependências
Nenhuma.

## Escopo Técnico

### Dependência e arquivos
- `composer.json` — dependência explícita `brick/math`.
- `app/Support/Decimal.php` — utilitário estático sem estado que recebe e retorna exclusivamente `Brick\Math\BigDecimal` para parsing/formatação pt-BR e agregações seguras em coleções vazias.
- `app/Casts/BigDecimalCast.php` — cast Eloquent `DECIMAL(4,2)` ⇄ `Brick\Math\BigDecimal` (escala padrão `2`, parametrizável).
- `tests/Unit/Support/DecimalTest.php`
- `tests/Unit/Casts/BigDecimalCastTest.php`

### Padrão de uso no domínio
- Todo atributo decimal em models, parâmetros/retornos de serviços e DTOs utiliza **`Brick\Math\BigDecimal`** (ou `?BigDecimal`).
- Operações aritméticas e comparações usam os métodos nativos de `BigDecimal`: `plus()`, `minus()`, `dividedBy(..., 2, RoundingMode::HalfUp)`, `compareTo()`, `isEqualTo()`, `isGreaterThan()`, `isLessThanOrEqualTo()`, `toScale(2)`, `toString()`.

### Contrato de `App\Support\Decimal`
| Método | Comportamento |
| :--- | :--- |
| `Decimal::parse(string $value, int $scale = 2): BigDecimal` | Aceita `"2"`, `"2.5"`, `"2.25"`, `"2,25"` (vírgula pt-BR) e espaços nas bordas, retornando `BigDecimal` na escala `2`. Rejeita mais de `$scale` casas, negativos, sinais, notação científica e texto com `InvalidArgumentException`. |
| `Decimal::isValid(string $value, int $scale = 2): bool` | Validação sem exceção, para uso em regras de formulário. |
| `Decimal::zero(int $scale = 2): BigDecimal` / `Decimal::maxScore(): BigDecimal` | `BigDecimal` `0.00` e `10.00` (teto global). |
| `Decimal::sum(iterable $values, int $scale = 2): BigDecimal` | Soma coleção de `BigDecimal\|string` retornando `0.00` quando vazia (diferente de `BigDecimal::sum()`, que exige ≥ 1 argumento). |
| `Decimal::average(iterable $values, int $scale = 2, RoundingMode $roundingMode = RoundingMode::HalfUp): ?BigDecimal` | Média aritmética em `BigDecimal` com arredondamento `RoundingMode::HalfUp` em 2 casas; retorna `null` para coleção vazia (base de **RN06**: sem `0.00` artificial). |
| `Decimal::format(BigDecimal $value, int $scale = 2): string` | Formata `BigDecimal` para exibição pt-BR com vírgula (`"2,50"`). |

### Contrato de `App\Casts\BigDecimalCast`
- `get()`: `null` → `null`; string/numérico do banco → `BigDecimal::of((string) $value)->toScale($scale, RoundingMode::Unnecessary)` (normalizando `"2.5"`/`"2.50"`/`2`).
- `set()`: aceita `BigDecimal` ou string válida (ponto ou vírgula via `Decimal::parse`) e persiste string decimal na escala configurada (`"2.50"`); `null` permanece `null`; rejeita `float` cru e valores com escala excedente.

## Fora de Escopo
- Migrations, models ou colunas que usem o cast (specs 05 e 08).
- Regras de validação Laravel (`Rule`) específicas de critérios ou avaliações.
- Formatação de moeda ou internacionalização além de pt-BR.

## Critérios de Aceite
- [x] `Decimal::parse('0.1')->plus(Decimal::parse('0.2'))->isEqualTo('0.30')` é `true` e retorna `Brick\Math\BigDecimal`.
- [x] Soma `Decimal::sum(['2.00', '3.00', '3.00', '2.00'])` é exatamente igual a `Decimal::maxScore()` (`10.00`).
- [x] `"2,25"` e `"2.25"` produzem o mesmo `BigDecimal` (`2.25`); `"2.255"`, `"-1"`, `"1e2"` e `"abc"` são rejeitados.
- [x] `Decimal::average([])` retorna `null`; `Decimal::average(['7.00', '8.00', '8.00'])` retorna `BigDecimal` `7.67` (`RoundingMode::HalfUp`).
- [x] `Decimal::format()` retorna vírgula decimal (`"2,50"`) e `BigDecimal::toString()` retorna ponto com 2 casas (`"2.50"`).
- [x] `BigDecimalCast` converte nos dois sentidos para `Brick\Math\BigDecimal`, preserva `null` e rejeita `float` cru ou escala excedente.
- [x] `brick/math` declarado explicitamente em `composer.json` e nenhum uso de `float`/`round()` na implementação.
- [x] `docker exec simposio-ufopa-app php artisan test` e `./vendor/bin/pint --test` passam; `changlog.md` atualizado.
