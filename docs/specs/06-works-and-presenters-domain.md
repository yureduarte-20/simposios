# 06 — Domínio de Trabalhos e Apresentadores

## Objetivo
Criar as entidades `Work` (com `uuid` imutável usado no QR Code) e `Presenter` (um ou mais apresentadores por trabalho), base para distribuição, avaliação e QR Codes (**RF03**, **UC02**).

## Dependências
- 02 — Domínio de Simpósios

## Escopo Técnico

### Arquivos a criar/modificar
- `database/migrations/xxxx_create_works_table.php`
- `database/migrations/xxxx_create_presenters_table.php`
- `app/Models/Work.php`
- `app/Models/Presenter.php`
- `app/Models/Symposium.php` — relação `works(): HasMany`.
- `database/factories/WorkFactory.php` (com `has(Presenter::factory()->main())` por padrão) e `PresenterFactory.php` (estado `main()`).
- `tests/Feature/Domain/WorkModelTest.php`

### Tabela `works` (DER)
| Coluna | Tipo | Regras |
| :--- | :--- | :--- |
| `id` | `bigIncrements` | PK |
| `symposium_id` | `foreignId` | `constrained('symposia')->cascadeOnDelete()` |
| `uuid` | `uuid` | `unique`, gerado automaticamente |
| `code` | `string(30)` | nullable; `unique(symposium_id, code)` |
| `title` | `string(500)` | obrigatório |
| `thematic_area` | `string(150)` | nullable |
| `timestamps` | | |

### Tabela `presenters` (DER)
| Coluna | Tipo | Regras |
| :--- | :--- | :--- |
| `id` | `bigIncrements` | PK |
| `work_id` | `foreignId` | `constrained('works')->cascadeOnDelete()` |
| `name` | `string(255)` | obrigatório |
| `email` | `string(255)` | nullable |
| `institution` | `string(255)` | nullable |
| `is_main` | `boolean` | default `false` |
| `timestamps` | | |

### Model `App\Models\Work`
- `uuid` gerado em `creating` com `Str::uuid()` (v4) quando vazio; **`uuid` fora do `$fillable`** e protegido contra alteração em `updating` (**UC02 / FA01**: QR Codes impressos continuam válidos).
- **Não** usar `HasUuids` (a PK continua `bigint`; o `uuid` é chave secundária).
- Relações: `symposium()`, `presenters()` (ordenados por `is_main desc, id`), `mainPresenter(): HasOne` (`is_main = true`).
- Accessor `presenter_names` (string com nomes separados por vírgula, principal primeiro).
- `getRouteKeyName()` **não** é alterado globalmente; rotas do avaliador usam `{work:uuid}` explicitamente (spec 17).

### Regra de integridade
- Cada trabalho deve ter **exatamente um** apresentador principal; garantido pela ação de salvamento da spec 13. Nesta spec, apenas a factory respeita a regra.

## Fora de Escopo
- CRUD administrativo e formulário com lista dinâmica de apresentadores (spec 13).
- Atribuições a avaliadores (spec 07) e geração de QR Code (spec 18).

## Critérios de Aceite
- [ ] Criar um `Work` sem `uuid` gera UUID v4 válido e único.
- [ ] Atualizar `title`/`code` mantém o `uuid` original; tentativa de alterar `uuid` é ignorada/rejeitada.
- [ ] `code` duplicado no mesmo simpósio viola a unique; o mesmo `code` em simpósios diferentes é permitido.
- [ ] `mainPresenter` e `presenter_names` retornam o principal primeiro.
- [ ] Excluir trabalho remove apresentadores; excluir simpósio remove trabalhos.
- [ ] Testes, Pint e `changlog.md` atualizados.
