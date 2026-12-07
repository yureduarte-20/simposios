# 21 — Painel Administrativo, Progresso e Ranking Final

## Objetivo
Exibir ao administrador o acompanhamento das avaliações e o ranking consolidado por simpósio, com detalhamento das notas por avaliador (**RF08**, **UC06**).

## Dependências
- 12 — Transições de Status (encerramento a partir da tela de resultados)
- 20 — Serviço de Consolidação de Resultados

## Escopo Técnico

### Rotas
| Método | URI | Nome | Controller |
| :--- | :--- | :--- | :--- |
| GET | `/admin/dashboard` | `admin.dashboard` (existente) | `Admin\DashboardController@index` |
| GET | `/admin/simposios/{symposium}/ranking` | `admin.symposia.ranking` | `Admin\RankingController@show` |

### Arquivos a criar/modificar
- `resources/views/admin/dashboard.blade.php` — substituir placeholder por `<livewire:admin.dashboard.symposia-overview />`: cartões por simpósio (status, nº de trabalhos, % de conclusão com barra) e atalhos para detalhe/ranking; estado vazio com "Cadastrar simpósio".
- `app/Http/Controllers/Admin/RankingController.php` + `resources/views/admin/ranking/show.blade.php`.
- `app/Livewire/Admin/Results/ProgressCards.php` — cartões: total de trabalhos, atribuições, concluídas, pendentes, % de conclusão.
- `app/Livewire/Admin/Results/EvaluatorProgressTable.php` — avaliadores com pendentes/concluídos.
- `app/Livewire/Admin/Results/RankingTable.php` — posição, título, apresentador, `2/3`, nota final (`tabular-nums`, *"Aguardando avaliação"* quando nula); linha expansível com notas por critério de cada avaliador e comentários (**UC06** passo 5).
- Aba **Resultados** do detalhe do simpósio (spec 10) passa a apontar para `admin.symposia.ranking`.
- Ação "Encerrar simpósio" reutilizando `StatusActions` (spec 12) na página de ranking.
- Versão de impressão do ranking (`print:hidden` em ações, `break-inside-avoid` nas linhas).
- `tests/Feature/Admin/RankingPageTest.php`, `tests/Feature/Admin/DashboardTest.php`

## Fora de Escopo
- Exportação de planilhas, certificados ou anais (fora do MVP).
- Atualização em tempo real via websockets (recarregar/`wire:poll` opcional de 30s apenas na página de ranking).

## Critérios de Aceite
- [ ] Dashboard lista simpósios com percentual de conclusão correto.
- [ ] Ranking ordena por nota final desc, mostra `recebidas/esperadas` e *"Aguardando avaliação"* sem `0,00`.
- [ ] Expandir um trabalho mostra as notas de cada avaliador por critério e os comentários.
- [ ] Cartões de progresso batem com `SymposiumResults::summary()`.
- [ ] Avaliador recebe `403` nas duas rotas.
- [ ] `npm run build`, testes, Pint e `changlog.md` atualizados.
