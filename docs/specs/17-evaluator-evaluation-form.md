# 17 — Formulário de Avaliação via QR Code (`/avaliar/{uuid}`)

## Objetivo
Entregar a tela mobile-first em que o avaliador, após escanear o QR Code, lança as notas dos critérios com soma em tempo real e salva a avaliação (**RF07**, **UC04** completo, **RN02–RN05**, **RNF01**).

## Dependências
- 09 — Policy de Autorização
- 12 — Transições de Status (estados `draft`/`active`/`closed` consolidados)
- 16 — Lista "Meus Trabalhos"

## Escopo Técnico

### Rota
| Método | URI | Nome | Middleware | Controller |
| :--- | :--- | :--- | :--- | :--- |
| GET | `/avaliar/{work:uuid}` | `evaluation.show` | `auth`, `active`, `role:evaluator` | `Evaluator\EvaluationController@show` |

- Visitante não autenticado → `/login` com `url.intended` preservado (**RN05**, já suportado pelo login).
- O `POST` do mapa de rotas é substituído pela ação Livewire, que chama `SubmitEvaluation` (spec 08).

### Arquivos a criar/modificar
- `app/Http/Controllers/Evaluator/EvaluationController.php` — `Gate::authorize('evaluation.view', $work)`; carrega simpósio, critérios ordenados, apresentadores e avaliação existente.
- `resources/views/evaluator/evaluations/show.blade.php` — layout enxuto (sem sidebar no mobile) e `<livewire:evaluator.evaluation-form :work="$work" />`.
- `app/Livewire/Evaluator/EvaluationForm.php` + view.
- `resources/views/errors/403.blade.php` — exibir `$exception->getMessage()` quando presente e botão **Meus Trabalhos** para avaliadores (**RN03 / FA02**).
- `app/Livewire/Evaluator/MyWorks.php` — trocar `url('/avaliar/...')` por `route('evaluation.show', $work)`.
- `tests/Feature/Evaluator/EvaluationFormTest.php`

### Comportamento da tela
- **Cabeçalho:** nome do simpósio, código/título, apresentador(es).
- **Campo por critério:** rótulo *"Coerência (0,00 a 2,00)"*, descrição opcional, `input` com `inputmode="decimal"`, `text-base`, `min-h-12`, aceitando vírgula.
- **Observações** (`comments`, opcional).
- **Total em tempo real:** rodapé fixo *"Total: 8,50 / 10,00"* calculado no navegador com Alpine sem `float` (em inteiros de 2 casas no JS, sem requisição a cada tecla — **RNF01**), enquanto toda validação e persistência no backend usa `Brick\Math\BigDecimal`; destaque de erro quando um campo excede o máximo.
- **Salvar:** `Gate::authorize('evaluation.submit')` + `SubmitEvaluation`; erros de validação destacados por campo (**FA03**); sucesso exibe *"Avaliação registrada com sucesso! Nota: X,XX / 10,00"* e botão **Meus Trabalhos**.
- **Reavaliação (FA04):** formulário pré-preenchido com as notas anteriores.
- **`closed` (FA05):** notas em somente leitura, sem botão salvar.
- **`draft` (FA06):** aviso *"Este simpósio ainda não foi aberto para avaliações."* e nenhum campo.
- **Não atribuído (FA02):** HTTP `403` com *"Este trabalho não está na sua lista de avaliação."*
- Sem dependências JS adicionais; página deve funcionar com Livewire + Alpine já empacotados.

## Fora de Escopo
- Geração/impressão do QR Code (specs 18 e 19).
- Salvamento offline/rascunho local.

## Critérios de Aceite
- [ ] Visitante em `/avaliar/{uuid}` → login → retorna ao mesmo `/avaliar/{uuid}`.
- [ ] Avaliador atribuído em simpósio `active` salva notas válidas e vê a mensagem com a nota total.
- [ ] Nota `2,5` em critério de máximo `2,00` é rejeitada e nada é salvo.
- [ ] Reabrir mostra notas anteriores e salvar novamente atualiza (sem duplicar).
- [ ] `closed`: somente leitura; `draft`: aviso sem formulário; não atribuído: `403` amigável com botão para "Meus Trabalhos".
- [ ] Admin acessando `/avaliar/{uuid}` recebe `403`; UUID inexistente retorna `404`.
- [ ] Inputs usam `inputmode="decimal"` e `text-base` (verificado em teste de renderização).
- [ ] `npm run build`, testes, Pint e `changlog.md` atualizados.
