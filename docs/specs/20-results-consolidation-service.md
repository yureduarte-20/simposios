# 20 — Serviço de Consolidação de Resultados e Progresso

## Objetivo
Calcular, em uma camada de serviço testável e independente de UI, o progresso das avaliações e a nota final consolidada de cada trabalho (**RN06**, base de **RF08** e **UC06**).

## Dependências
- 08 — Domínio de Avaliações

## Escopo Técnico

### Arquivos a criar
- `app/Services/Results/SymposiumResults.php`
- `app/Data/Results/ProgressSummary.php`, `WorkResult.php`, `EvaluatorProgress.php` (DTOs `readonly`).
- `tests/Unit/Services/SymposiumResultsTest.php` (feature-level com banco)

### Contrato
| Método | Retorno |
| :--- | :--- |
| `summary(Symposium): ProgressSummary` | `totalWorks`, `totalAssignments`, `completedEvaluations`, `pendingEvaluations`, `completionPercent` (inteiro 0–100, arredondado para baixo). |
| `ranking(Symposium): Collection<WorkResult>` | Por trabalho: `position` (`null` sem nota), `work`, `presenterNames`, `receivedCount`, `expectedCount` (ex.: `2/3`), `finalScore: ?BigDecimal`, `evaluations` (por avaliador: nome, notas por critério, total, comentário). |
| `evaluatorProgress(Symposium): Collection<EvaluatorProgress>` | Por avaliador: nome, atribuídos, concluídos, pendentes. |

### Regras
- `finalScore = Decimal::average(totais das avaliações concluídas)` retornando `?BigDecimal` com arredondamento `RoundingMode::HalfUp` em 2 casas; `null` quando não há avaliação — exibido como *"Aguardando avaliação"*, **nunca** `0,00` (**RN06**).
- Ordenação: `finalScore` desc (`BigDecimal::compareTo`); trabalhos sem nota ao final; empate desempatado por `code` e depois `title` (posição compartilhada para notas iguais — ver decisões no `00-index.md`).
- Consultas com eager loading e agregações, sem N+1; cálculo numérico sempre via `Brick\Math\BigDecimal` (`Decimal`).

## Fora de Escopo
- Telas de painel e ranking (spec 21).
- Exportação CSV/PDF.

## Critérios de Aceite
- [x] Trabalho com totais `7,00`, `8,00`, `8,00` tem nota final `7,67`.
- [x] Trabalho sem avaliação tem `finalScore === null` e aparece após os avaliados.
- [x] `receivedCount/expectedCount` e `completionPercent` corretos em cenário com atribuições parciais.
- [x] Progresso por avaliador conta pendentes e concluídos corretamente.
- [x] Número de queries constante para 5 ou 50 trabalhos.
- [x] Testes, Pint e `changlog.md` atualizados.
