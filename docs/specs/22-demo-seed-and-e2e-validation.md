# 22 — Dados de Demonstração e Validação Ponta a Ponta do MVP

## Objetivo
Garantir que o ciclo completo do simpósio (UC01 → UC06) funcione integrado, com dados de demonstração para ensaio local e um teste de fluxo ponta a ponta que proteja o MVP contra regressões.

## Dependências
- 01 a 21 (todas as specs anteriores)

## Escopo Técnico

### Arquivos a criar/modificar
- `database/seeders/DemoSymposiumSeeder.php` (executado **somente** em `local`):
  - 1 simpósio `active` com 4 critérios (`Coerência 2,00`, `Domínio no Assunto 3,00`, `Metodologia 3,00`, `Apresentação Visual 2,00`).
  - 12 trabalhos com apresentadores; 4 avaliadores ativos (+1 inativo); distribuição com 2–3 avaliadores por trabalho; parte das avaliações já registradas.
  - 1 simpósio `draft` incompleto e 1 `closed` com ranking pronto.
  - Idempotente (pode rodar várias vezes).
- `database/seeders/DatabaseSeeder.php` — chamar `DemoSymposiumSeeder` apenas em `app()->isLocal()`.
- `tests/Feature/EndToEnd/SymposiumLifecycleTest.php` — fluxo: admin cria simpósio → cadastra critérios até `10,00` → ativa → cadastra trabalhos → cria avaliadores → distribui → avaliador acessa `/avaliar/{uuid}` deslogado, autentica, é devolvido e avalia → admin vê ranking → encerra → avaliação fica somente leitura.
- `AGENTS.md` / `README.md` — instruções de execução local (`migrate --seed`, credenciais de demonstração, `APP_URL` para QR Codes em rede local).
- Revisão de `changlog.md` consolidando a entrega do MVP.

### Checklist de revisão transversal
- [x] Nenhuma rota com Livewire full-page; nenhuma coluna `role` em `users`.
- [x] Nenhum `float` em cálculo de notas (`grep` por `(float)`, `floatval`, `round(` em `app/`; uso consistente de `Brick\Math\BigDecimal`).
- [x] Todas as rotas `/admin/*` com `role:admin` e `/avaliador/*`, `/avaliar/*` com `role:evaluator` e `active`.
- [x] Páginas do avaliador seguem os padrões mobile-first (`min-h-11` nos botões, `text-base` e `inputmode="decimal"` nos campos), cobertos pelos testes de renderização.

## Fora de Escopo
- Novas funcionalidades; somente integração, correções e documentação.
- Testes de navegador (Dusk) e de carga.

## Critérios de Aceite
- [x] Seed em `local` gera dados de demonstração sem erros e de forma idempotente.
- [x] `SymposiumLifecycleTest` passa cobrindo UC01 a UC06.
- [x] Checklist de revisão transversal sem pendências.
- [x] `npm run build`, `php artisan test` e `./vendor/bin/pint --test` passam integralmente.
- [x] `changlog.md` e `AGENTS.md` atualizados.
