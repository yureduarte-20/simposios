# 08 — Domínio de Avaliações e Ação de Submissão

## Objetivo
Criar as entidades `Evaluation` e `EvaluationScore` e a ação transacional que valida e persiste (ou atualiza) a avaliação de um avaliador para um trabalho (**RN02**, **RN04**, **RNF02**, **RNF04**).

## Dependências
- 01 — Aritmética de Notas com `Brick\Math\BigDecimal`
- 05 — Domínio de Critérios
- 07 — Domínio de Distribuição

## Escopo Técnico

### Arquivos a criar/modificar
- `database/migrations/xxxx_create_evaluations_table.php`
- `database/migrations/xxxx_create_evaluation_scores_table.php`
- `app/Models/Evaluation.php`, `app/Models/EvaluationScore.php`
- `app/Models/Assignment.php` — `evaluation(): HasOne`.
- `app/Models/Symposium.php` — `hasEvaluations(): bool` (existe avaliação em algum trabalho do simpósio).
- `app/Actions/Evaluations/SubmitEvaluation.php`
- `app/Exceptions/EvaluationNotAllowedException.php`
- `database/factories/EvaluationFactory.php`, `EvaluationScoreFactory.php`
- `tests/Feature/Actions/SubmitEvaluationTest.php`

### Tabela `evaluations` (DER)
| Coluna | Tipo | Regras |
| :--- | :--- | :--- |
| `id` | `bigIncrements` | PK |
| `assignment_id` | `foreignId` | `unique`, `constrained()->cascadeOnDelete()` |
| `total_score` | `decimal(4,2)` | `0.00–10.00` |
| `comments` | `text` | nullable |
| `timestamps` | | |

- A unicidade de **RN04** (`work_id`, `evaluator_id`) é garantida por `assignments.unique(work_id, evaluator_id)` + `evaluations.assignment_id unique`.

### Tabela `evaluation_scores` (DER)
| Coluna | Tipo | Regras |
| :--- | :--- | :--- |
| `id` | `bigIncrements` | PK |
| `evaluation_id` | `foreignId` | `constrained()->cascadeOnDelete()` |
| `criterion_id` | `foreignId` | `constrained('criteria')->restrictOnDelete()` |
| `score` | `decimal(4,2)` | `0.00–10.00` |
| `timestamps` | | |

- `unique(evaluation_id, criterion_id)`. `CHECK` constraints apenas em `pgsql`.
- Casts `total_score` e `score` → `BigDecimalCast::class` (`Brick\Math\BigDecimal`).

### Ação `App\Actions\Evaluations\SubmitEvaluation`
```php
public function handle(Assignment $assignment, array $scores, ?string $comments): Evaluation
// $scores: [criterion_id => '2.50', ...]
```
1. Recarrega o simpósio do trabalho; se `! $status->acceptsEvaluations()` → `EvaluationNotAllowedException` (`draft`: *"Este simpósio ainda não foi aberto para avaliações."*; `closed`: *"Este simpósio está encerrado e não aceita alterações."*).
2. Exige nota para **todos** os critérios do simpósio, sem critérios extras/de outro simpósio → `ValidationException` com chaves `scores.{criterion_id}`.
3. Para cada nota: `Decimal::isValid()` / `Decimal::parse()`, até 2 casas, `0.00 ≤ nota ≤ criterion.max_score` via `BigDecimal` (mensagem: *"A nota de {critério} deve estar entre 0,00 e X,XX."* — **UC04 / FA03**).
4. `total = Decimal::sum(...)` (`BigDecimal`); garante `total->isLessThanOrEqualTo(Decimal::maxScore())`.
5. Dentro de `DB::transaction()`: `updateOrCreate` da avaliação pelo `assignment_id`, `upsert` das notas e cálculo de `total_score` no PHP.
6. Retorna a avaliação com `scores` carregados.

## Fora de Escopo
- Autorização do avaliador (policy na spec 09) — a ação assume um `Assignment` válido.
- Interface do formulário e soma em tempo real (spec 17).
- Cálculo de médias e ranking (spec 20).

## Critérios de Aceite
- [ ] Submissão válida cria 1 avaliação e N notas com `total_score` exato (ex.: `1.75 + 2.50 + 3.00 + 2.00 = 9.25`).
- [ ] Segunda submissão para o mesmo `assignment` **atualiza** (não duplica) avaliação e notas (**FA04**).
- [ ] Nota acima do `max_score`, negativa, com 3 casas ou critério faltante gera `ValidationException` e **nada** é persistido.
- [ ] Simpósio `draft` ou `closed` lança `EvaluationNotAllowedException`.
- [ ] Falha simulada no meio do salvamento não deixa avaliação parcial (rollback comprovado em teste).
- [ ] `Symposium::hasEvaluations()` reflete corretamente a existência de avaliações.
- [ ] Testes, Pint e `changlog.md` atualizados.
