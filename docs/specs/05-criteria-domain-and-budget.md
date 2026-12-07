# 05 — Domínio de Critérios e Orçamento de 10,00 Pontos

## Objetivo
Criar a entidade `Criterion` vinculada ao simpósio e o serviço que controla o **teto global de 10,00 pontos** por simpósio (**RF02**, **RN01**).

## Dependências
- 01 — Aritmética de Notas (`Score`, `ScoreCast`)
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
- `protected $table = 'criteria'`; cast `max_score => ScoreCast`.
- Relação `symposium(): BelongsTo`.

### Serviço `App\Services\Criteria\CriteriaBudget`
| Método | Retorno |
| :--- | :--- |
| `allocated(Symposium $s, ?int $ignoreCriterionId = null): Score` | Soma dos `max_score` (ignorando um critério em edição). |
| `remaining(Symposium $s, ?int $ignoreCriterionId = null): Score` | `10.00 - allocated`. |
| `canAllocate(Symposium $s, Score $maxScore, ?int $ignoreCriterionId = null): bool` | `allocated + maxScore ≤ 10.00`. |
| `isComplete(Symposium $s): bool` | `allocated == 10.00` exatamente. |
| `nextDisplayOrder(Symposium $s): int` | `max(display_order) + 1`. |

- A soma é feita em PHP com `Score::sum()` (nunca `SUM()` retornando float do banco).

### Regra `App\Rules\WithinCriteriaBudget`
- Construtor: `Symposium $symposium`, `?int $ignoreCriterionId`.
- Falha com: *"A soma dos critérios não pode ultrapassar 10,00. Saldo disponível: X,XX."* (**UC01 / FA01**).
- Também valida formato (`Score::isValidString`) e intervalo `0.01–10.00`.

## Fora de Escopo
- Telas de gestão de critérios (spec 11).
- Trava de edição após avaliações e trava de ativação (spec 12).
- Reordenação via UI.

## Critérios de Aceite
- [ ] Critérios `2.00 + 3.00 + 3.00 + 2.00` resultam em `isComplete() === true` e `remaining() == 0.00`.
- [ ] Tentar alocar `0.01` além de `10.00` faz `canAllocate()` retornar `false` e a regra falhar com o saldo formatado em pt-BR.
- [ ] Ao editar um critério, seu próprio valor é desconsiderado (`ignoreCriterionId`).
- [ ] `max_score` é lido como `Score` e persistido como `DECIMAL(4,2)`.
- [ ] Excluir um simpósio remove seus critérios (cascade).
- [ ] Testes, Pint e `changlog.md` atualizados.
