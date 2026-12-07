# 10 — Administração de Simpósios (Listagem, Cadastro, Edição e Detalhe)

## Objetivo
Entregar ao administrador o CRUD de simpósios (exceto exclusão) e a página de detalhe que funciona como **hub** do evento (**RF01**, **UC01** passos 1–2).

## Dependências
- 02 — Domínio de Simpósios
- 04 — Kit de Componentes

## Escopo Técnico

### Rotas (`routes/web.php`, grupo `['auth', 'active', 'role:admin']`, prefixo `admin`, nome `admin.`)
| Método | URI | Nome | Controller |
| :--- | :--- | :--- | :--- |
| GET | `/admin/simposios` | `admin.symposia.index` | `Admin\SymposiumController@index` |
| GET | `/admin/simposios/novo` | `admin.symposia.create` | `@create` |
| GET | `/admin/simposios/{symposium}` | `admin.symposia.show` | `@show` |
| GET | `/admin/simposios/{symposium}/editar` | `admin.symposia.edit` | `@edit` |

- Persistência feita pelos componentes Livewire (arquitetura `Rota → Controller → Blade → Livewire`); **não** registrar `store/update` HTTP nem componentes full-page.

### Arquivos a criar
- `app/Http/Controllers/Admin/SymposiumController.php`
- `app/Livewire/Admin/Symposia/SymposiumTable.php` + view — busca por nome/edição, filtro por status (`x-badge` com `label()`), paginação, ordenação por `start_date desc`, `x-empty-state` com ação "Cadastrar simpósio".
- `app/Livewire/Admin/Symposia/SymposiumForm.php` + view — modos criar/editar; campos `name`, `edition`, `start_date`, `end_date`, `description`; validação pt-BR (`end_date` `after_or_equal:start_date`); ao criar, status `draft`; redireciona para `admin.symposia.show` com flash *"Simpósio salvo."*
- Views Blade: `resources/views/admin/symposia/{index,create,edit,show}.blade.php` usando `<x-app-layout>` + `<x-sidebar>` + `<x-page-header>`.
- `show`: cabeçalho com nome, edição, período, `x-badge` de status e navegação por abas para **Critérios**, **Trabalhos**, **Distribuição** e **Resultados**. Cada aba aponta para a rota nomeada quando `Route::has()` for verdadeiro; caso contrário, exibe estado *"Em breve"* (mesmo padrão da sidebar).
- `tests/Feature/Admin/SymposiumManagementTest.php`

### Regras
- Simpósio `closed` não pode ser editado (formulário em somente leitura com aviso).
- O status **não** é editável neste formulário (spec 12).
- O link "Simpósios" da sidebar passa a ficar ativo automaticamente (rota `admin.symposia.index` existente).

## Fora de Escopo
- Exclusão de simpósios (não prevista no RF01).
- Alteração de status/ativação (spec 12) e gestão de critérios (spec 11).
- Painel de progresso (spec 21).

## Critérios de Aceite
- [ ] Admin lista, filtra por status, busca, cria, edita e visualiza simpósios.
- [ ] Simpósio criado nasce `draft`; `end_date < start_date` é rejeitado com mensagem em pt-BR.
- [ ] Simpósio `closed` não pode ser alterado via componente (teste chamando o método Livewire).
- [ ] Avaliador recebe `403` em todas as rotas `/admin/simposios*`.
- [ ] Nenhuma rota usa componente Livewire full-page (`php artisan route:list` mostra apenas controllers).
- [ ] `npm run build`, testes, Pint e `changlog.md` atualizados.
