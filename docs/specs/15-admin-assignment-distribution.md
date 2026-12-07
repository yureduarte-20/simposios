# 15 — Distribuição de Trabalhos para Avaliadores

## Objetivo
Permitir ao administrador atribuir trabalhos a avaliadores dentro de um simpósio, selecionando **por avaliador** ou **por trabalho** (**RF05**, **UC03** passos 2–5, **FA01**).

## Dependências
- 07 — Domínio de Distribuição
- 13 — Administração de Trabalhos
- 14 — Administração de Avaliadores

## Escopo Técnico

### Rota
| Método | URI | Nome | Controller |
| :--- | :--- | :--- | :--- |
| GET | `/admin/simposios/{symposium}/distribuicao` | `admin.symposia.assignments.index` | `Admin\AssignmentController@index` |

- A persistência ocorre no componente Livewire (substitui o `POST` sugerido no mapa de rotas, mantendo a arquitetura `Rota → Controller → Blade → Livewire`).

### Arquivos a criar
- `app/Http/Controllers/Admin/AssignmentController.php`
- `resources/views/admin/assignments/index.blade.php`
- `app/Livewire/Admin/Assignments/AssignmentManager.php` + view:
  - Alternância de modo **Por avaliador** / **Por trabalho**.
  - Modo avaliador: seleciona um avaliador ativo e marca (checkboxes com busca) os trabalhos do simpósio.
  - Modo trabalho: seleciona um trabalho e marca os avaliadores ativos.
  - Botão "Salvar distribuição" e resumo atualizado: nº de trabalhos por avaliador e nº de avaliadores por trabalho (destacando trabalhos sem avaliador).
- `app/Actions/Assignments/SyncAssignments.php`
  - `forEvaluator(Symposium, User $evaluator, array $workIds)` e `forWork(Work, array $evaluatorIds)`.
  - Valida que trabalhos pertencem ao simpósio e usuários têm role `evaluator` e estão ativos.
  - Executa em `DB::transaction()` calculando inclusões e remoções.
- `tests/Feature/Admin/AssignmentManagementTest.php`

### Regras
- **FA01**: remover um vínculo que já possui avaliação é **bloqueado** com *"Não é possível remover {avaliador} de {trabalho}: a avaliação já foi registrada."* (toda a operação é revertida).
- Simpósio `closed`: somente leitura.
- Avaliadores inativos não aparecem para novas atribuições, mas vínculos existentes permanecem visíveis.

## Fora de Escopo
- Distribuição automática/aleatória.
- Notificação aos avaliadores.

## Critérios de Aceite
- [ ] Atribuir 3 trabalhos a um avaliador cria 3 vínculos; desmarcar 1 sem avaliação remove o vínculo.
- [ ] Modo por trabalho produz o mesmo resultado no banco que o modo por avaliador.
- [ ] Tentar remover vínculo avaliado bloqueia a operação inteira e exibe a mensagem.
- [ ] IDs de trabalho de outro simpósio ou de usuário não-avaliador são rejeitados.
- [ ] Resumo exibe contagens corretas após salvar.
- [ ] Testes, Pint e `changlog.md` atualizados.
