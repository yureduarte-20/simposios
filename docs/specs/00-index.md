# 00 — Índice de Especificações Técnicas (Ordem de Execução)

Specs atômicas do MVP do **Sistema de Avaliação de Trabalhos Acadêmicos em Simpósios**, derivadas de [01-visao-e-casos-de-uso.md](../01-visao-e-casos-de-uso.md) e [der_simposios.puml](../der_simposios.puml). Implemente **uma spec por vez, na ordem abaixo**; uma spec só começa quando todas as suas dependências estiverem concluídas.

> **Já entregue antes destas specs (base):** autenticação (login, "Lembrar de mim", rate limit, `intended`, logout), papéis `admin`/`evaluator` com `spatie/laravel-permission`, seeders de papéis/usuários, comando `app:create-user`, design system Tailwind v4 + Preline e sidebar contextual.

## Ordem de execução

| # | Spec | Resumo | Depende de | Status |
| :-: | :--- | :--- | :--- | :--- |
| 01 | [score-arithmetic](01-score-arithmetic.md) | Padronização decimal com `Brick\Math\BigDecimal`, helper pt-BR `Decimal` e `BigDecimalCast`. | Nenhuma | [x] Concluída |
| 02 | [symposium-domain](02-symposium-domain.md) | Tabela/model `Symposium` e enum de status `draft/active/closed`. | Nenhuma | [x] Concluída |
| 03 | [user-active-status](03-user-active-status.md) | Coluna `is_active`, bloqueio de login e middleware para contas inativas. | Nenhuma | [x] Concluída |
| 04 | [ui-kit-alignment](04-ui-kit-alignment.md) | Componentes Blade alinhados aos tokens visuais + `page-header`, `badge`, `empty-state`, `flash`. | Nenhuma | [x] Concluída |
| 05 | [criteria-domain-and-budget](05-criteria-domain-and-budget.md) | Model `Criterion`, serviço de orçamento e regra do teto de 10,00. | 01, 02 | [x] Concluída |
| 06 | [works-and-presenters-domain](06-works-and-presenters-domain.md) | Models `Work` (uuid imutável) e `Presenter` (principal + coapresentadores). | 02 | [x] Concluída |
| 07 | [assignments-domain](07-assignments-domain.md) | Tabela N:N trabalho × avaliador com unicidade. | 03, 06 | [x] Concluída |
| 08 | [evaluations-domain-and-submission](08-evaluations-domain-and-submission.md) | Models de avaliação/notas e ação transacional `SubmitEvaluation`. | 01, 05, 07 | [x] Concluída |
| 09 | [evaluation-authorization-policy](09-evaluation-authorization-policy.md) | `EvaluationPolicy` (`view`/`submit`) com mensagens amigáveis de negação. | 03, 07, 08 | [x] Concluída |
| 10 | [admin-symposia-crud](10-admin-symposia-crud.md) | Listagem, cadastro, edição e página-hub do simpósio. | 02, 04 | [x] Concluída |
| 11 | [admin-criteria-management](11-admin-criteria-management.md) | Gestão de critérios com barra de saldo até 10,00 e reordenação. | 05, 10 | [x] Concluída |
| 12 | [symposium-status-and-integrity-locks](12-symposium-status-and-integrity-locks.md) | Ativar (soma = 10,00), encerrar e travar critérios após ativação/avaliações. | 08, 11 | [x] Concluída |
| 13 | [admin-works-crud](13-admin-works-crud.md) | CRUD de trabalhos com lista dinâmica de apresentadores. | 06, 08, 10 | [x] Concluída |
| 14 | [admin-evaluators-crud](14-admin-evaluators-crud.md) | Cadastro, edição e desativação de avaliadores. | 03, 04 | [x] Concluída |
| 15 | [admin-assignment-distribution](15-admin-assignment-distribution.md) | Distribuição por avaliador ou por trabalho, com bloqueio de vínculo já avaliado. | 07, 13, 14 | [x] Concluída |
| 16 | [evaluator-my-works](16-evaluator-my-works.md) | Lista "Meus Trabalhos" mobile com status Pendente/Avaliado. | 08, 09 | [x] Concluída |
| 17 | [evaluator-evaluation-form](17-evaluator-evaluation-form.md) | Formulário `/avaliar/{uuid}` com soma em tempo real e estados draft/closed/403. | 09, 12, 16 | [x] Concluída |
| 18 | [qr-code-individual](18-qr-code-individual.md) | QR Code SVG local por trabalho (visualizar e baixar). | 13, 17 | [x] Concluída |
| 19 | [qr-code-batch-print](19-qr-code-batch-print.md) | Página de impressão em lote com `break-inside-avoid`. | 18 | [x] Concluída |
| 20 | [results-consolidation-service](20-results-consolidation-service.md) | Serviço de progresso e média final (RN06) sem `0,00` artificial. | 08 | [x] Concluída |
| 21 | [admin-progress-and-ranking](21-admin-progress-and-ranking.md) | Dashboard com progresso e ranking expansível por avaliador. | 12, 20 | [x] Concluída |
| 22 | [demo-seed-and-e2e-validation](22-demo-seed-and-e2e-validation.md) | Dados de demonstração e teste ponta a ponta UC01→UC06. | 01–21 | [x] Concluída |

## Grafo de dependências

```mermaid
flowchart LR
    S01[01 BigDecimal] --> S05[05 Critérios]
    S02[02 Simpósio] --> S05
    S02 --> S06[06 Trabalhos]
    S03[03 Usuário ativo] --> S07[07 Atribuições]
    S06 --> S07
    S01 --> S08[08 Avaliações]
    S05 --> S08
    S07 --> S08
    S08 --> S09[09 Policy]
    S03 --> S09
    S02 --> S10[10 Admin Simpósios]
    S04[04 UI Kit] --> S10
    S05 --> S11[11 Admin Critérios]
    S10 --> S11
    S11 --> S12[12 Status e Travas]
    S08 --> S12
    S10 --> S13[13 Admin Trabalhos]
    S08 --> S13
    S03 --> S14[14 Admin Avaliadores]
    S04 --> S14
    S13 --> S15[15 Distribuição]
    S14 --> S15
    S09 --> S16[16 Meus Trabalhos]
    S16 --> S17[17 Formulário QR]
    S12 --> S17
    S17 --> S18[18 QR Individual]
    S13 --> S18
    S18 --> S19[19 QR Lote]
    S08 --> S20[20 Resultados]
    S20 --> S21[21 Ranking]
    S12 --> S21
    S21 --> S22[22 E2E]
    S19 --> S22
    S15 --> S22
```

## Regras válidas para todas as specs
- Arquitetura `Rota → Controller → View Blade → Livewire embutido`; nada de Livewire full-page em rotas.
- Papéis apenas via `spatie/laravel-permission`; nunca coluna `role` em `users`.
- Notas e limites sempre representados como `Brick\Math\BigDecimal` (escala 2, via `BigDecimalCast` e helper `Decimal`) no PHP e `DECIMAL(4,2)` no banco; nunca `float`.
- Cada spec termina com testes passando, `pint --test` limpo, `npm run build` (quando houver UI) e **entrada em `changlog.md`**.
- Comandos executados no container: `docker exec simposio-ufopa-app ...`.

## Decisões de arquitetura para aprovação
Pontos em que a documentação é omissa ou ambígua; as specs seguem a opção indicada até decisão contrária:

1. **Apresentadores em tabela própria (`presenters`)**, conforme o DER, em vez dos campos `presenter_name`/`presenter_email` citados no RF03.
2. **`display_order`** (DER) em vez de `order` (RF02) para a ordem dos critérios.
3. **Persistência via Livewire**: os `POST` de `/avaliar/{uuid}` e `/distribuicao` do mapa de rotas são substituídos por ações dos componentes Livewire, mantendo a arquitetura obrigatória.
4. **Transições de status restritas** a `draft → active` e `active → closed`; não há reabertura nem volta para rascunho no MVP.
5. **Critérios só mudam de estrutura em `draft`** (criar, alterar `max_score`, remover); em `active` apenas nome, descrição e ordem — consequência de "ativo exige soma 10,00" + RN01.
6. **"Meus Trabalhos" mostra apenas simpósios `active`** (UC05); trabalhos de simpósios encerrados continuam acessíveis em modo leitura pela URL do QR Code.
7. **Empate no ranking**: mesma posição para notas iguais, ordenação secundária por código e título.
8. **QR Code em SVG** com `simplesoftwareio/simple-qrcode`
