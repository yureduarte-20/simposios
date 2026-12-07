# 16 — Lista "Meus Trabalhos" do Avaliador

## Objetivo
Substituir o placeholder de `/avaliador/trabalhos` pela lista real de trabalhos atribuídos ao avaliador, servindo de fallback quando a câmera/QR Code falhar (**RF07**, **UC05**).

## Dependências
- 08 — Domínio de Avaliações
- 09 — Policy de Autorização

## Escopo Técnico

### Arquivos a criar/modificar
- `app/Http/Controllers/Evaluator/WorkController.php` — continua retornando `evaluator.works.index`.
- `resources/views/evaluator/works/index.blade.php` — embute `<livewire:evaluator.my-works />`.
- `app/Livewire/Evaluator/MyWorks.php` + view (Mobile-First):
  - Consulta apenas atribuições do usuário autenticado em simpósios `active`, agrupadas por simpósio (nome + edição), com eager loading (`work.mainPresenter`, `evaluation`) para evitar N+1.
  - Cartão por trabalho (alvo de toque inteiro, `min-h-11`): código, título, apresentador(es), `x-badge` **Pendente** ou **Avaliado — Nota X,XX**.
  - Cartão inteiro leva para `/avaliar/{uuid}` — usar `url('/avaliar/'.$work->uuid)` até a spec 17 registrar a rota nomeada `evaluation.show` e então trocar para `route()`.
  - Resumo no topo: *"3 de 5 trabalhos avaliados"*.
  - Busca por título/código (útil com muitos trabalhos).
  - `x-empty-state`: *"Nenhum trabalho foi atribuído a você ainda. Procure a coordenação do simpósio."*
- `tests/Feature/Evaluator/MyWorksTest.php`

### Regras
- Nunca exibir trabalhos de outros avaliadores (**RN03**).
- Simpósios `draft` não aparecem (ainda não abertos); `closed` não aparecem nesta lista (ver decisões no `00-index.md`).

## Fora de Escopo
- Formulário de avaliação (spec 17).
- Leitor de QR Code embutido no app (a leitura usa a câmera nativa do celular).

## Critérios de Aceite
- [ ] Avaliador vê somente seus trabalhos, agrupados por simpósio ativo.
- [ ] Status muda de **Pendente** para **Avaliado — Nota 9,25** após existir avaliação.
- [ ] Trabalhos de simpósios `draft`/`closed` e de outros avaliadores não aparecem.
- [ ] Página sem atribuições exibe o estado vazio.
- [ ] Teste garante número fixo de queries independentemente da quantidade de trabalhos (sem N+1).
- [ ] Testes, Pint e `changlog.md` atualizados.
