# 07 — Domínio de Distribuição (Atribuições Trabalho × Avaliador)

## Objetivo
Criar a tabela de atribuições N:N entre trabalhos e avaliadores, que é a fonte de verdade da **trava de distribuição** (**RF05**, **RN03**) e a âncora da unicidade de avaliação (**RN04**).

## Dependências
- 03 — Status Ativo/Inativo de Usuários
- 06 — Domínio de Trabalhos e Apresentadores

## Escopo Técnico

### Arquivos a criar/modificar
- `database/migrations/xxxx_create_assignments_table.php`
- `app/Models/Assignment.php`
- `app/Models/Work.php` — `assignments(): HasMany`, `evaluators(): BelongsToMany` (via `assignments`, `withTimestamps()`).
- `app/Models/User.php` — `assignments(): HasMany` (FK `evaluator_id`), `assignedWorks(): BelongsToMany`.
- `database/factories/AssignmentFactory.php` (cria avaliador com role `evaluator`).
- `tests/Feature/Domain/AssignmentModelTest.php`

### Tabela `assignments` (DER)
| Coluna | Tipo | Regras |
| :--- | :--- | :--- |
| `id` | `bigIncrements` | PK |
| `work_id` | `foreignId` | `constrained('works')->cascadeOnDelete()` |
| `evaluator_id` | `foreignId` | `constrained('users')->restrictOnDelete()` |
| `timestamps` | | |

- `unique(work_id, evaluator_id)` e índice em `evaluator_id`.

### Model `App\Models\Assignment`
- Relações: `work()`, `evaluator()` (`User`).
- Scope `forEvaluator(User $user)`.
- Helper estático `Assignment::exists(Work $work, User $user): bool` (consultado pela policy da spec 09).

## Fora de Escopo
- Tela de distribuição e regras de remoção de vínculo já avaliado (spec 15).
- Validação de que o usuário possui a role `evaluator` ao atribuir (feita no serviço da spec 15).
- Avaliações (spec 08).

## Critérios de Aceite
- [x] Atribuição duplicada `(work_id, evaluator_id)` viola a unique.
- [x] `$work->evaluators` e `$user->assignedWorks` retornam os vínculos corretos.
- [x] Excluir um trabalho remove suas atribuições; excluir um usuário com atribuições é bloqueado pela FK.
- [x] Testes, Pint e `changlog.md` atualizados.
