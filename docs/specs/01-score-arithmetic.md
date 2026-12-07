# 01 — Aritmética de Notas sem Ponto Flutuante (`Score`)

## Objetivo
Criar o valor de domínio `Score` que representa notas e limites (`max_score`, `score`, `total_score`, médias) como **inteiros em centésimos**, eliminando imprecisão de `float` em todas as somas e comparações com o teto de `10.00` (**RNF04**, base de **RN01**, **RN02** e **RN06**).

## Dependências
Nenhuma.

## Escopo Técnico

### Arquivos a criar
- `app/Support/Score.php` — value object imutável (`final readonly class`).
- `app/Casts/ScoreCast.php` — cast Eloquent `DECIMAL(4,2)` ⇄ `Score`.
- `tests/Unit/Support/ScoreTest.php`
- `tests/Unit/Casts/ScoreCastTest.php`

### Contrato de `App\Support\Score`
| Método | Comportamento |
| :--- | :--- |
| `Score::fromString(string $value): self` | Aceita `"2"`, `"2.5"`, `"2.25"`, `"2,25"` (vírgula pt-BR) e espaços nas bordas. Rejeita mais de 2 casas, negativos, notação científica e texto com `InvalidArgumentException`. |
| `Score::fromCents(int $cents): self` | Construção direta; rejeita negativos. |
| `Score::zero(): self` / `Score::max(): self` | `0.00` e `10.00` (teto global). |
| `cents(): int` | Valor interno em centésimos. |
| `add(Score $other): self` / `subtract(Score $other): self` | Aritmética inteira; `subtract` com resultado negativo lança exceção. |
| `compare(Score $other): int`, `equals()`, `greaterThan()`, `lessThanOrEqual()` | Comparações inteiras. |
| `Score::sum(iterable $scores): self` | Soma de coleção. |
| `Score::average(iterable $scores): ?self` | Média aritmética com arredondamento *half-up* para 2 casas usando apenas inteiros; retorna `null` para coleção vazia (base de **RN06**: sem `0.00` artificial). |
| `toDecimalString(): string` | `"2.50"` (persistência e comparação). |
| `format(): string` | `"2,50"` (exibição pt-BR). |
| `isValidString(string $value): bool` (estático) | Validação sem exceção, para uso em regras de formulário. |

### Contrato de `App\Casts\ScoreCast`
- `get()`: `null` → `null`; string/numérico do banco → `Score::fromString((string) $value)` (normalizando `"2.5"`/`"2.50"`).
- `set()`: aceita `Score` ou string válida e persiste `toDecimalString()`; `null` permanece `null`.

## Fora de Escopo
- Migrations, models ou colunas que usem o cast (specs 05 e 08).
- Regras de validação Laravel (`Rule`) específicas de critérios ou avaliações.
- Formatação de moeda ou internacionalização além de pt-BR.

## Critérios de Aceite
- [ ] `Score::fromString('0.1')->add(Score::fromString('0.2'))->equals(Score::fromString('0.3'))` é `true`.
- [ ] Soma de `2.00 + 3.00 + 3.00 + 2.00` é exatamente igual a `Score::max()`.
- [ ] `"2,25"` e `"2.25"` produzem o mesmo valor; `"2.255"`, `"-1"`, `"1e2"` e `"abc"` são rejeitados.
- [ ] `Score::average([])` retorna `null`; `average(['7.00','8.00','8.00'])` retorna `7.67` (half-up).
- [ ] `format()` retorna vírgula decimal e `toDecimalString()` retorna ponto com 2 casas.
- [ ] `ScoreCast` converte nos dois sentidos e preserva `null`.
- [ ] Nenhum uso de `float`/`round()` sobre valores fracionários na implementação.
- [ ] `docker exec simposio-ufopa-app php artisan test` e `./vendor/bin/pint --test` passam; `changlog.md` atualizado.
