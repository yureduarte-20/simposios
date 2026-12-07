# 14 — Administração de Avaliadores

## Objetivo
Permitir ao administrador cadastrar, listar, editar e desativar/reativar usuários com perfil `evaluator` (**RF04**, **UC03** passo 1).

## Dependências
- 03 — Status Ativo/Inativo de Usuários
- 04 — Kit de Componentes

## Escopo Técnico

### Rotas
| Método | URI | Nome | Controller |
| :--- | :--- | :--- | :--- |
| GET | `/admin/avaliadores` | `admin.evaluators.index` | `Admin\EvaluatorController@index` |
| GET | `/admin/avaliadores/novo` | `admin.evaluators.create` | `@create` |
| GET | `/admin/avaliadores/{evaluator}/editar` | `admin.evaluators.edit` | `@edit` |

- Binding `{evaluator}` resolve `User` com role `evaluator` (`Route::bind` ou consulta no controller); outros usuários → `404`.

### Arquivos a criar
- `app/Http/Controllers/Admin/EvaluatorController.php`
- `resources/views/admin/evaluators/{index,create,edit}.blade.php`
- `app/Livewire/Admin/Evaluators/EvaluatorTable.php` + view — busca por nome/e-mail, filtro ativo/inativo, nº de trabalhos atribuídos, ação "Desativar"/"Reativar" com `x-confirm-dialog`.
- `app/Livewire/Admin/Evaluators/EvaluatorForm.php` + view — `name`, `email` (único, normalizado em minúsculas), `password` + confirmação (obrigatória na criação, opcional na edição, mínimo 8).
- `app/Actions/Users/CreateEvaluator.php` — cria usuário e `assignRole('evaluator')` em transação.
- `app/Console/Commands/CreateUserCommand.php` — refatorar para reutilizar a mesma lógica de criação (evitar duplicação de regras).
- `tests/Feature/Admin/EvaluatorManagementTest.php`

### Regras
- Nunca criar coluna `role`; papel apenas via Spatie.
- Desativar não remove atribuições nem avaliações; o avaliador perde acesso imediatamente (middleware da spec 03).
- O admin não pode alterar o papel de um avaliador nesta tela.

## Fora de Escopo
- Gestão de outros administradores.
- Envio de credenciais por e-mail (fora do MVP).
- Exclusão física de usuários.

## Critérios de Aceite
- [x] Admin cria avaliador; ele faz login e é redirecionado para `/avaliador/trabalhos`.
- [x] E-mail duplicado (inclusive com maiúsculas) é rejeitado.
- [x] Editar sem preencher senha mantém a senha anterior.
- [x] Desativar impede login e encerra sessão ativa; reativar restaura o acesso.
- [x] Usuário `admin` não aparece na listagem nem é editável por `/admin/avaliadores/{id}/editar` (`404`).
- [x] Testes do comando `app:create-user` continuam passando após a refatoração.
- [x] Testes, Pint e `changlog.md` atualizados.
