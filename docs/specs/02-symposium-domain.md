# 02 — Domínio de Simpósios (Schema, Model e Status)

## Objetivo
Criar a entidade `Symposium` com seu ciclo de vida (`draft` → `active` → `closed`) como base de todos os demais módulos (**RF01**).

## Dependências
Nenhuma.

## Escopo Técnico

### Arquivos a criar
- `database/migrations/xxxx_create_symposia_table.php`
- `app/Enums/SymposiumStatus.php`
- `app/Models/Symposium.php`
- `database/factories/SymposiumFactory.php`
- `tests/Unit/Enums/SymposiumStatusTest.php`
- `tests/Feature/Domain/SymposiumModelTest.php`

### Tabela `symposia`
| Coluna | Tipo | Regras |
| :--- | :--- | :--- |
| `id` | `bigIncrements` | PK |
| `name` | `string(255)` | obrigatório |
| `edition` | `string(50)` | obrigatório (ex.: `2026`, `XII Edição`) |
| `start_date` | `date` | obrigatório |
| `end_date` | `date` | obrigatório, `>= start_date` |
| `description` | `text` | nullable |
| `status` | `string(20)` | default `draft`, indexado |
| `timestamps` | | |

- `CHECK (end_date >= start_date)` e `CHECK (status IN ('draft','active','closed'))` aplicados via `DB::statement` **apenas quando o driver for `pgsql`** (SQLite dos testes ignora); a regra também é garantida na validação da aplicação.

### Enum `App\Enums\SymposiumStatus` (string-backed)
- Casos: `Draft = 'draft'`, `Active = 'active'`, `Closed = 'closed'`.
- `label(): string` → `Rascunho`, `Ativo`, `Encerrado`.
- `acceptsEvaluations(): bool` → `true` apenas para `Active` (**RN04**).
- `isReadOnly(): bool` → `true` apenas para `Closed`.

### Model `App\Models\Symposium`
- `protected $table = 'symposia'` explícito.
- `$fillable`: `name`, `edition`, `start_date`, `end_date`, `description` (**`status` fora do fillable**; só muda via ação dedicada da spec 12).
- Casts: `start_date`/`end_date` → `date`, `status` → `SymposiumStatus`.
- Scopes: `scopeActive()`, `scopeWithStatus(SymposiumStatus $status)`.
- Relações a serem acrescentadas pelas specs seguintes (`criteria`, `works`) — não criar placeholders vazios aqui.

### Factory
- Estado padrão `draft`; estados `active()` e `closed()` (definindo `status` via `forceFill`/atributo direto da factory).

## Fora de Escopo
- Telas, rotas, controllers ou componentes Livewire (spec 10).
- Regras de transição de status e trava de `10.00` (spec 12).
- Critérios, trabalhos e qualquer relacionamento.

## Critérios de Aceite
- [ ] `php artisan migrate:fresh` cria `symposia` em PostgreSQL com os `CHECK` constraints; testes em SQLite passam.
- [ ] Novo simpósio sem status explícito é persistido como `SymposiumStatus::Draft`.
- [ ] `Symposium::create([... 'status' => 'active'])` **não** altera o status (mass assignment protegido).
- [ ] `label()`, `acceptsEvaluations()` e `isReadOnly()` retornam os valores especificados para os três casos.
- [ ] `Symposium::active()->get()` retorna apenas simpósios ativos.
- [ ] Testes, Pint e `changlog.md` atualizados.
