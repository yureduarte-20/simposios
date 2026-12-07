# 04 — Alinhamento do Kit de Componentes Blade ao Design System

## Objetivo
Padronizar os componentes reutilizáveis existentes em `resources/views/components` para que todas as telas administrativas e do avaliador usem a mesma identidade visual (tokens de `resources/css/app.css`), sem classes legadas `dark:*`/cinzas genéricas que não fazem parte do projeto.

## Dependências
Nenhuma.

## Escopo Técnico

### Arquivos a modificar
- `resources/views/components/input.blade.php`
- `resources/views/components/select/index.blade.php` e `select/native.blade.php`
- `resources/views/components/button/index.blade.php` e `button/outline.blade.php`
- `resources/views/components/alert.blade.php`
- `resources/views/components/toast.blade.php` (+ função Alpine `toast()` se estiver ausente em `resources/js/app.js`)
- `resources/views/components/confirm-dialog.blade.php`
- `resources/views/components/switch.blade.php`
- `resources/views/components/errors.blade.php`

### Arquivos a criar
- `resources/views/components/page-header.blade.php` — título (`font-display`), descrição opcional e slot `actions`.
- `resources/views/components/badge.blade.php` — variantes `neutral`, `brand`, `accent`, `success`, `danger` (usado para status de simpósio e de avaliação).
- `resources/views/components/empty-state.blade.php` — mensagem acionável + slot de ação.
- `resources/views/components/flash.blade.php` — exibe `session('success')`/`session('error')` via `x-toast`.
- `tests/Feature/Components/UiKitTest.php` — renderização via `Blade::render()`.

### Regras de estilo (de `AGENTS.md` e `docs/skills/frontend-design.md`)
- Tokens: `bg-surface`, `bg-canvas`, `text-ink`, `text-ink-muted`, `border-line`, `bg-primary`/`hover:bg-primary-hover`, `text-danger`/`bg-danger-soft`, `bg-brand-*`, `bg-accent-*`.
- Inputs com `text-base` em telas mobile (evita zoom no iOS) e alvo de toque `min-h-11`.
- Rótulos em sentence case, sem ALL-CAPS e sem `→` em botões; textos em pt-BR (`Fechar`, não `Close`).
- Erros com `role="alert"` e foco visível.

## Fora de Escopo
- Criação de telas de domínio (specs 10+).
- Modo escuro (não existe paleta dark aprovada).
- Novas dependências JS.

## Critérios de Aceite
- [x] `grep -rn "dark:" resources/views/components` não retorna ocorrências.
- [x] `x-input` com erro de validação exibe borda `border-danger` e mensagem com `role="alert"`.
- [x] `x-badge` renderiza as 5 variantes; `x-page-header` renderiza título, descrição e ações.
- [x] `x-flash` exibe mensagem de sessão `success` via toast.
- [x] Telas existentes (login, dashboard, meus trabalhos, sidebar) continuam renderizando sem erro.
- [x] `npm run build`, testes, Pint e `changlog.md` atualizados.
