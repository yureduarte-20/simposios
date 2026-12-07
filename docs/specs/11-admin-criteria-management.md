# 11 — Administração de Critérios de Avaliação

## Objetivo
Permitir ao administrador cadastrar, editar, reordenar e remover critérios de um simpósio com indicador visual do saldo de pontos até `10,00` (**RF02**, **RN01**, **UC01** passos 3–7, **FA01**).

## Dependências
- 05 — Domínio de Critérios e Orçamento
- 10 — Administração de Simpósios

## Escopo Técnico

### Rota
| Método | URI | Nome | Controller |
| :--- | :--- | :--- | :--- |
| GET | `/admin/simposios/{symposium}/criterios` | `admin.symposia.criteria.index` | `Admin\CriterionController@index` |

- CRUD inline no componente Livewire (sem rotas `create/edit` separadas).

### Arquivos a criar
- `app/Http/Controllers/Admin/CriterionController.php`
- `resources/views/admin/criteria/index.blade.php`
- `app/Livewire/Admin/Criteria/CriteriaManager.php` + view:
  - **Indicador de orçamento**: barra de progresso `allocated / 10,00` e texto *"2,00 / 10,00 — Restam 8,00 pontos"* (valores com `tabular-nums`); estado completo destacado quando `isComplete()`.
  - Lista ordenada por `display_order` com nome, descrição, faixa *"0,00 a 2,00"*, ações editar/remover (com `x-confirm-dialog`) e mover para cima/baixo.
  - Formulário (criar/editar): `name` (obrigatório, ≤150), `description` (opcional), `max_score` (`inputmode="decimal"`, aceita vírgula) validado por `WithinCriteriaBudget`.
  - Novos critérios recebem `CriteriaBudget::nextDisplayOrder()`.
- `tests/Feature/Admin/CriteriaManagementTest.php`

### Regras
- Toda soma/validação usa `Brick\Math\BigDecimal`, `Decimal` e `CriteriaBudget` (nunca `float`).
- Simpósio `closed`: componente em somente leitura.
- As travas por status `active` e por existência de avaliações serão adicionadas na spec 12 — esta spec deve isolar as operações (`save`, `delete`, `move`) em métodos únicos para receber essas guardas.

## Fora de Escopo
- Ativação do simpósio e travas pós-avaliação (spec 12).
- Exibição dos critérios ao avaliador (spec 17).

## Critérios de Aceite
- [ ] Cadastrar `2,00`, `3,00`, `3,00`, `2,00` atualiza o indicador até *"10,00 / 10,00 — Restam 0,00 pontos"*.
- [ ] Cadastrar critério que ultrapasse `10,00` é bloqueado com *"A soma dos critérios não pode ultrapassar 10,00. Saldo disponível: X,XX."*
- [ ] Editar um critério recalcula o saldo desconsiderando seu valor anterior.
- [ ] Reordenação persiste `display_order` e reflete na listagem.
- [ ] Rota inacessível para avaliadores (`403`); critérios de outro simpósio não são manipuláveis (scoped binding/consulta restrita).
- [ ] Testes, Pint e `changlog.md` atualizados.
