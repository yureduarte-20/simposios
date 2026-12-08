# 13 — Administração de Trabalhos e Apresentadores

## Objetivo
Permitir ao administrador cadastrar, listar, editar e remover trabalhos de um simpósio, com um ou mais apresentadores (**RF03**, **UC02** passos 1–3, **FA01**).

## Dependências
- 06 — Domínio de Trabalhos e Apresentadores
- 08 — Domínio de Avaliações (bloqueio de exclusão de trabalho avaliado)
- 10 — Administração de Simpósios

## Escopo Técnico

### Rotas (scoped bindings: `->scopeBindings()`)
| Método | URI | Nome | Controller |
| :--- | :--- | :--- | :--- |
| GET | `/admin/simposios/{symposium}/trabalhos` | `admin.symposia.works.index` | `Admin\WorkController@index` |
| GET | `/admin/simposios/{symposium}/trabalhos/novo` | `admin.symposia.works.create` | `@create` |
| GET | `/admin/simposios/{symposium}/trabalhos/{work}/editar` | `admin.symposia.works.edit` | `@edit` |

### Arquivos a criar
- `app/Http/Controllers/Admin/WorkController.php`
- `resources/views/admin/works/{index,create,edit}.blade.php`
- `app/Livewire/Admin/Works/WorkTable.php` + view — busca por título, código, área temática ou apresentador; filtro por área temática do simpósio; colunas código, título, apresentador principal, nº de avaliadores atribuídos; ações editar/remover; paginação.
- `app/Livewire/Admin/Works/WorkForm.php` + view — `code` (opcional, único no simpósio), `title`, select Preline para `thematic_area_id` e link “Criar área temática” alinhado à direita, que abre modal acessível; lista dinâmica de apresentadores (adicionar/remover, mínimo 1, seleção de **exatamente um** principal via radio). Áreas pertencem ao simpósio e não podem ser duplicadas após normalizar espaços e caixa.
- `app/Actions/Works/SaveWork.php` — cria/atualiza trabalho e sincroniza apresentadores em `DB::transaction()`.
- `app/Actions/Works/DeleteWork.php` — bloqueia exclusão quando houver avaliação registrada.
- `tests/Feature/Admin/WorkManagementTest.php`

### Regras
- Editar dados nunca altera o `uuid` (**FA01**).
- Exclusão bloqueada com *"Este trabalho já possui avaliações registradas e não pode ser removido."*; sem avaliações, remove em cascata atribuições e apresentadores.
- Simpósio `closed`: somente leitura (sem criar, editar ou remover).

## Fora de Escopo
- QR Code individual e impressão em lote (specs 18 e 19).
- Distribuição de avaliadores (spec 15).
- Importação de trabalhos por planilha.

## Critérios de Aceite
- [x] Admin cadastra trabalho com 2 apresentadores (1 principal) e o `uuid` é gerado.
- [x] Salvar sem apresentador, sem principal ou com 2 principais é rejeitado.
- [x] Código duplicado no mesmo simpósio é rejeitado; editar o título mantém o `uuid`.
- [x] Trabalho com avaliação não pode ser removido; trabalho sem avaliação é removido.
- [x] Trabalho de outro simpósio na URL retorna `404` (scoped binding).
- [x] Área temática é catálogo separado e isolado por simpósio; textos anteriores são migrados para relações.
- [x] Formulário usa select Preline e modal para criar área, selecionando-a sem salvar/submeter o trabalho.
- [x] Testes, Pint e `changlog.md` atualizados.
