# 05 — Domínio de Critérios e Orçamento de 10,00 Pontos

## Objetivo
Criar a entidade `Criterion` vinculada ao simpósio e o serviço que controla o **teto global de 10,00 pontos** por simpósio (**RF02**, **RN01**).

## Dependências
- 01 — Aritmética de Notas com `Brick\Math\BigDecimal` (`Decimal`, `BigDecimalCast`)
- 02 — Domínio de Simpósios

## Escopo Técnico

### Arquivos a criar/modificar
- `database/migrations/xxxx_create_criteria_table.php`
- `app/Models/Criterion.php`
- `app/Models/Symposium.php` — relação `criteria(): HasMany` ordenada por `display_order`.
- `app/Services/Criteria/CriteriaBudget.php`
- `app/Rules/WithinCriteriaBudget.php`
- `database/factories/CriterionFactory.php`
- `tests/Unit/Services/CriteriaBudgetTest.php`
- `tests/Feature/Domain/CriterionModelTest.php`

### Tabela `criteria` (conforme `docs/der_simposios.puml`)
| Coluna | Tipo | Regras |
| :--- | :--- | :--- |
| `id` | `bigIncrements` | PK |
| `symposium_id` | `foreignId` | `constrained('symposia')->cascadeOnDelete()` |
| `name` | `string(150)` | obrigatório |
| `description` | `text` | nullable |
| `max_score` | `decimal(4,2)` | `0.01 ≤ max_score ≤ 10.00` |
| `display_order` | `unsignedSmallInteger` | ordem no formulário |
| `timestamps` | | |

- Índice `(symposium_id, display_order)`. `CHECK (max_score BETWEEN 0.01 AND 10.00)` apenas em `pgsql`.
- Nome da coluna `display_order` (DER) em vez de `order` (palavra reservada SQL).

### Model `App\Models\Criterion`
- `protected $table = 'criteria'`; cast `max_score => BigDecimalCast::class` (retornando `Brick\Math\BigDecimal`).
- Relação `symposium(): BelongsTo`.

### Serviço `App\Services\Criteria\CriteriaBudget`
| Método | Retorno |
| :--- | :--- |
| `allocated(Symposium $s, ?int $ignoreCriterionId = null): BigDecimal` | Soma dos `max_score` (ignorando um critério em edição). |
| `remaining(Symposium $s, ?int $ignoreCriterionId = null): BigDecimal` | `10.00 - allocated` (`Decimal::maxScore()->minus($allocated)`). |
| `canAllocate(Symposium $s, BigDecimal $maxScore, ?int $ignoreCriterionId = null): bool` | `allocated->plus($maxScore)->isLessThanOrEqualTo(Decimal::maxScore())`. |
| `isComplete(Symposium $s): bool` | `allocated->isEqualTo(Decimal::maxScore())` exatamente. |
| `nextDisplayOrder(Symposium $s): int` | `max(display_order) + 1`. |

- A soma é feita em PHP com `Decimal::sum()` sobre `Brick\Math\BigDecimal` (nunca `SUM()` retornando float do banco).

### Regra `App\Rules\WithinCriteriaBudget`
- Construtor: `Symposium $symposium`, `?int $ignoreCriterionId`.
- Falha com: *"A soma dos critérios não pode ultrapassar 10,00. Saldo disponível: X,XX."* (**UC01 / FA01**, formatado via `Decimal::format()`).
- Também valida formato (`Decimal::isValid()`) e intervalo `0.01–10.00` com `BigDecimal`.

## Fora de Escopo
- Telas de gestão de critérios (spec 11).
- Trava de edição após avaliações e trava de ativação (spec 12).
- Reordenação via UI.

## Critérios de Aceite
- [x] Critérios `2.00 + 3.00 + 3.00 + 2.00` resultam em `isComplete() === true` e `remaining() == 0.00`.
- [x] Tentar alocar `0.01` além de `10.00` faz `canAllocate()` retornar `false` e a regra falhar com o saldo formatado em pt-BR.
- [x] Ao editar um critério, seu próprio valor é desconsiderado (`ignoreCriterionId`).
- [x] `max_score` é lido como `Brick\Math\BigDecimal` (escala 2) e persistido como `DECIMAL(4,2)`.
- [x] Excluir um simpósio remove seus critérios (cascade).
- [x] Testes, Pint e `changlog.md` atualizados.
