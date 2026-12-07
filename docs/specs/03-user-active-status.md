# 03 — Status Ativo/Inativo de Usuários

## Objetivo
Permitir **desativar** usuários (especialmente avaliadores — **RF04**) sem excluí-los, preservando o histórico de atribuições e avaliações, e impedir que contas inativas acessem o sistema.

## Dependências
Nenhuma (estende a autenticação e o `spatie/laravel-permission` já implementados).

## Escopo Técnico

### Arquivos a criar/modificar
- `database/migrations/xxxx_add_is_active_to_users_table.php` — `boolean('is_active')->default(true)->index()` após `password`.
- `app/Models/User.php` — cast `is_active => boolean`; scopes `scopeActive()` e `scopeEvaluators()` (`role('evaluator')` do Spatie); `is_active` **fora** do `$fillable`.
- `app/Http/Middleware/EnsureUserIsActive.php` — se o usuário autenticado estiver inativo: `Auth::logout()`, invalida sessão, regenera token e redireciona para `route('login')` com erro `Sua conta está desativada. Procure a coordenação do simpósio.`
- `bootstrap/app.php` — alias `active` para o middleware.
- `routes/web.php` — aplicar `active` aos grupos `auth` de `admin` e `avaliador` (`['auth', 'active', 'role:...']`).
- `app/Livewire/Auth/LoginForm.php` — após `Auth::attempt` bem-sucedido, rejeitar usuário inativo (logout + mensagem acima) **sem** consumir tentativa extra do rate limiter.
- `database/factories/UserFactory.php` — estado `inactive()`.
- `tests/Feature/Auth/InactiveUserTest.php`

### Regras
- Usuário inativo não autentica nem mantém sessão já aberta (o middleware cobre o caso de desativação durante o evento).
- O cookie "Lembrar de mim" de um usuário inativo não deve conceder acesso (coberto pelo middleware).

## Fora de Escopo
- Tela de gestão/desativação de avaliadores (spec 14).
- Exclusão física de usuários.
- Alterações no comando `app:create-user` (usuários criados nascem ativos pelo default da coluna).

## Critérios de Aceite
- [x] Migration adiciona `is_active` com default `true`; usuários existentes permanecem ativos.
- [x] Login de usuário inativo falha com a mensagem especificada e o usuário permanece `guest`.
- [x] Usuário autenticado que é desativado é deslogado na próxima requisição a `/admin/*` ou `/avaliador/*`.
- [x] `User::evaluators()->active()` retorna somente avaliadores ativos.
- [x] Todos os testes existentes de autenticação continuam passando.
- [x] Testes, Pint e `changlog.md` atualizados.
