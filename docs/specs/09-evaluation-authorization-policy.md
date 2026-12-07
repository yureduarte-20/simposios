# 09 — Policy de Autorização de Avaliações

## Objetivo
Centralizar em uma Laravel Policy as regras de quem pode **ver** e **salvar** a avaliação de um trabalho (**RNF03**, **RN03**, **RN04**), para uso por controllers e componentes Livewire.

## Dependências
- 03 — Status Ativo/Inativo de Usuários
- 07 — Domínio de Distribuição
- 08 — Domínio de Avaliações

## Escopo Técnico

### Arquivos a criar/modificar
- `app/Policies/EvaluationPolicy.php`
- `app/Providers/AppServiceProvider.php` — registro das abilities:
  - `Gate::define('evaluation.view', [EvaluationPolicy::class, 'view'])`
  - `Gate::define('evaluation.submit', [EvaluationPolicy::class, 'submit'])`
- `tests/Feature/Policies/EvaluationPolicyTest.php`

### Contrato
| Ability | Assinatura | Regra | Mensagem de negação |
| :--- | :--- | :--- | :--- |
| `evaluation.view` | `view(User $user, Work $work): Response` | usuário ativo, com role `evaluator`, **atribuído** ao trabalho | *"Este trabalho não está na sua lista de avaliação."* |
| `evaluation.submit` | `submit(User $user, Work $work): Response` | regras de `view` **e** `symposium.status === active` | `draft`: *"Este simpósio ainda não foi aberto para avaliações."* / `closed`: *"Este simpósio está encerrado e não aceita alterações."* |

- Retornar `Illuminate\Auth\Access\Response::deny($mensagem)` para que a página 403 exiba a mensagem amigável.
- `view` permite acesso em `draft` (a tela mostra aviso — **FA06**) e `closed` (somente leitura — **FA05**); o bloqueio de **edição** é feito por `submit`.
- Administradores **não** avaliam: role `admin` sem role `evaluator` recebe negação.

## Fora de Escopo
- Rotas e telas que consomem a policy (specs 16 e 17).
- Policies de entidades administrativas (o acesso admin já é garantido por `role:admin`).

## Critérios de Aceite
- [x] Avaliador atribuído e ativo: `view` permitido; `submit` permitido apenas com simpósio `active`.
- [x] Avaliador não atribuído: `view` e `submit` negados com a mensagem de **RN03**.
- [x] Avaliador inativo ou usuário apenas `admin`: negados.
- [x] `submit` em `draft`/`closed` negado com a mensagem correspondente.
- [x] Testes, Pint e `changlog.md` atualizados.
