# 12 — Transições de Status do Simpósio e Travas de Integridade

## Objetivo
Controlar o ciclo de vida do simpósio (ativar e encerrar) e proteger critérios contra alterações que corromperiam notas já lançadas (**RN01** trava de ativação e integridade pós-avaliação, **RN04**, **UC01 FA02/FA03**, **UC06** passo 6).

## Dependências
- 08 — Domínio de Avaliações (`Symposium::hasEvaluations()`)
- 11 — Administração de Critérios

## Escopo Técnico

### Arquivos a criar/modificar
- `app/Actions/Symposia/ChangeSymposiumStatus.php`
- `app/Exceptions/InvalidStatusTransitionException.php`
- `app/Services/Criteria/CriteriaLock.php`
- `app/Livewire/Admin/Symposia/StatusActions.php` + view (embutido em `admin/symposia/show.blade.php`)
- `app/Livewire/Admin/Criteria/CriteriaManager.php` — aplicar `CriteriaLock` em salvar/remover.
- `tests/Feature/Actions/ChangeSymposiumStatusTest.php`
- `tests/Feature/Admin/CriteriaLockTest.php`

### Transições permitidas (`ChangeSymposiumStatus::handle(Symposium, SymposiumStatus $to)`)
| De | Para | Pré-condição | Erro |
| :--- | :--- | :--- | :--- |
| `draft` | `active` | `CriteriaBudget::isComplete()` (soma **exatamente** `10.00`) | *"Os critérios precisam somar exatamente 10,00 para ativar o simpósio. Soma atual: X,XX."* |
| `active` | `closed` | nenhuma | — |
| demais | — | — | *"Transição de status não permitida."* |

- Status alterado com `forceFill(['status' => ...])->save()` dentro de `DB::transaction()` e `lockForUpdate()` no simpósio.

### `CriteriaLock`
- `canChangeStructure(Symposium): bool` → `true` somente se `status === draft` **e** `! hasEvaluations()`.
- Com estrutura bloqueada: criar critério, alterar `max_score` e remover critério são rejeitados com *"Os critérios não podem ter a pontuação alterada ou ser removidos porque o simpósio já está ativo ou possui avaliações registradas."*; editar `name`, `description` e reordenar continua permitido enquanto o status não for `closed`.

### UI (`StatusActions`)
- `draft`: botão "Ativar simpósio" habilitado apenas quando a soma for `10,00`; caso contrário, desabilitado com a explicação do saldo.
- `active`: botão "Encerrar simpósio" com `x-confirm-dialog` informando que as avaliações ficarão somente leitura.
- `closed`: nenhuma ação; badge "Encerrado".

## Fora de Escopo
- Reabertura de simpósio encerrado ou retorno a `draft` (não previsto na documentação — ver decisões no `00-index.md`).
- Bloqueios no formulário de avaliação (spec 17, via policy da spec 09).

## Critérios de Aceite
- [ ] Ativar com soma `9,99` ou `0,00` falha com a mensagem e o status permanece `draft`.
- [ ] Ativar com soma `10,00` muda para `active`; encerrar muda para `closed`.
- [ ] `closed → active`, `active → draft` e `draft → closed` são rejeitados.
- [ ] Com simpósio `active` ou com avaliações, alterar `max_score`, criar ou remover critério é bloqueado; renomear é permitido (exceto em `closed`).
- [ ] Testes, Pint e `changlog.md` atualizados.
