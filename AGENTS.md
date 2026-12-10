# AGENTS.md — Guia de Engenharia e Regras do Projeto

Este documento define a arquitetura obrigatória, as convenções técnicas, as regras de negócio e o fluxo de trabalho para desenvolvedores e agentes de IA que atuam no **Sistema de Avaliação de Trabalhos Acadêmicos em Simpósios**.

---

## 1. Fonte Única de Verdade (`docs/`)

Toda decisão de escopo, requisito funcional, regra de negócio e fluxo de tela deve obedecer à documentação oficial localizada na pasta `docs/`:

- **Documento Principal:** [docs/01-visao-e-casos-de-uso.md](docs/01-visao-e-casos-de-uso.md) — contém a visão do MVP, escopo fechado (e itens explicitamente fora de escopo), Requisitos Funcionais (**RF01–RF08**), Regras de Negócio (**RN01–RN06**), Requisitos Não Funcionais (**RNF01–RNF05**), Especificação de Casos de Uso (**UC01–UC06**) e Mapa de Rotas.
- **Modelo de Dados (Referência):** [docs/der_simposios.puml](docs/der_simposios.puml) e `docs/der_simposios.png`.
  - **Atenção sobre papéis (`roles`):** Diferentemente do rascunho inicial no DER que ilustrava uma coluna `role` em `users`, este projeto utiliza **exclusivamente o pacote `spatie/laravel-permission`** (`HasRoles`, tabelas `roles`, `permissions`, `model_has_roles`, etc.). **Nunca** crie ou utilize uma coluna `role` manual na tabela `users`.
- **Identidade Visual e Design:** [docs/skills/frontend-design.md](docs/skills/frontend-design.md).

> Antes de implementar qualquer nova funcionalidade, consulte `docs/01-visao-e-casos-de-uso.md` para garantir aderência ao escopo e às regras de negócio.

---

## 2. Registro Obrigatório de Alterações (`changlog.md`)

> **REGRA INEGOCIÁVEL:** Toda e qualquer alteração relevante realizada no projeto (novas features, correções de bugs, mudanças de banco de dados/migrations, rotas, componentes Livewire, design system, dependências ou suíte de testes) **DEVE ser obrigatoriamente registrada no arquivo `changlog.md`** na raiz do projeto antes da conclusão da tarefa.

Ao atualizar `changlog.md`:
- Mantenha a ordem cronológica reversa (alterações mais recentes no topo).
- Agrupe as entradas por tipo (`Adicionado`, `Alterado`, `Corrigido`, `Removido`, `Segurança`) com data (`YYYY-MM-DD`) e referência clara aos arquivos, rotas e regras de negócio impactados.
- Nunca conclua uma entrega deixando `changlog.md` desatualizado em relação ao código implementado.

---

## 3. Arquitetura Obrigatória do Backend e UI

O sistema segue estritamente a arquitetura em camadas:

```text
Rota (routes/web.php) -> Controller (app/Http/Controllers) -> View Blade (resources/views) -> Componente Livewire (<livewire:... />)
```

### Regras arquiteturais estritas:
1. **Proibido Full-Page Livewire nas Rotas:** Nunca registre componentes Livewire diretamente em `routes/web.php` (não usar `Route::livewire(...)` nem `Route::get('/rota', MeuComponente::class)`).
2. **Controllers sempre retornam Views Blade:** Toda rota web aponta para um Controller (ou Action invocável) que aplica autorizações/prepara dados de contexto e retorna uma view Blade tradicional.
3. **Componentes Livewire embutidos:** A interatividade reativa (formulários, tabelas filtráveis, lançamento de notas em tempo real) vive em componentes Livewire (`App\Livewire\...`) renderizados dentro das views Blade através da tag `<livewire:pasta.componente />`.
4. **Precisão e Integridade:**
   - Persistência de avaliações deve ocorrer dentro de `DB::transaction()` (**RNF02**).
   - Cálculos de notas e limites de critérios devem evitar ponto flutuante (`FLOAT`), usando `DECIMAL(4,2)` no banco e **`Brick\Math\BigDecimal`** (`brick/math`, com `App\Casts\BigDecimalCast` e `App\Support\Decimal`) no PHP (**RNF04**).

---

## 4. Autenticação e Autorização (`spatie/laravel-permission`)

- **Model `User`:** Utiliza a trait `Spatie\Permission\Traits\HasRoles` (`App\Models\User`).
- **Papéis oficiais (guard `web`):**
  - `admin`: Administrador do simpósio (acesso a `/admin/*`).
  - `evaluator`: Avaliador presencial (acesso a `/avaliador/*` e `/avaliar/*`).
- **Middlewares:** Os aliases `role`, `permission` e `role_or_permission` estão registrados em `bootstrap/app.php` (padrão Laravel 11+/12).
- **Segurança de Autenticação:**
  - **Não** existe rota pública de cadastro (`/register` é proibido pelo escopo do MVP).
  - Login com e-mail, senha e "Lembrar de mim" (`remember`), com `RateLimiter` ativo (máximo de 5 tentativas por `email + IP`) e regeneração de sessão (`session()->regenerate()`).
  - Logout via `POST /logout` com invalidação de sessão e regeneração do token CSRF.
  - **Fluxo QR Code (`url.intended` — RN05):** O login deve sempre priorizar `redirect()->intended(...)`. Quando não houver URL `intended`, redirecionar com base no papel via `$user->hasRole('admin')` (`/admin/dashboard`) ou `$user->hasRole('evaluator')` (`/avaliador/trabalhos`).

---

## 5. Convenções de Frontend e Design System

- **Stack Frontend:** Tailwind CSS v4 + **Preline UI v5.1** + Alpine.js (integrado ao Livewire 4) + Livewire 4.
- **Configuração Tailwind CSS v4:** Toda a paleta e tokens visuais são definidos diretamente em `resources/css/app.css` usando a diretiva `@theme` e variáveis CSS em `:root`. **Não criar `tailwind.config.js`**.
- **Identidade Visual:**
  - Superfície base (`canvas`): `#F5F7FA` / Superfície elevada (`surface`): `#FFFFFF`
  - Tipografia principal (`ink`): `#102132` / Secundária (`ink-muted`): `#4B5E71`
  - Cor de marca (`brand` / `--primary`): Esmeralda acadêmica `#0B5D4B` (`brand-600`)
  - Cor de destaque (`accent`): Ocre `#C98A1B` (`accent-500`)
  - Tipografia: `Newsreader` (`font-display`) para títulos principais e `Plus Jakarta Sans` (`font-sans`) para interface e notas numéricas (com `tabular-nums` quando aplicável).
- **Responsividade por Perfil:**
  - **Avaliador (`evaluator`) e Login:** Estritamente **Mobile-First**, otimizado para uso com uma mão no celular após escanear QR Code (`text-base` em inputs para evitar zoom automático no iOS, alvos de toque confortáveis >= 44px, campos numéricos com `inputmode="decimal"`).
  - **Administrador (`admin`):** Otimizado para desktop/tablet com tabelas, filtros e impressão limpa (`print:hidden` e `break-inside-avoid` nos cartões de QR Code — **RNF05**).
- **Idioma da Interface:** Português do Brasil (`pt-BR`) com copy direto, voz ativa e mensagens de erro acionáveis.
- **URL pública para QR Codes:** configure `APP_URL` com o endereço HTTPS público que avaliadores usarão no evento. Os QR Codes codificam URLs absolutas `/avaliar/{uuid}` geradas com `route('evaluation.show', $work)`; valide essa variável no ambiente de produção antes de imprimir os cartões. Em rede local, celulares precisam alcançar o hostname/IP configurado; `localhost` aponta para o próprio celular, não para o servidor.
- **Dados demonstrativos:** `DemoSymposiumSeeder` é invocado por `DatabaseSeeder` somente em `local`; pode ser repetido para recriar/atualizar simpósios e contas identificados como demo. Não rode essas credenciais em produção.

---

## 6. Regras de Negócio Críticas

1. **RN01 — Teto Global de `10.00` Pontos:**
   - Cada critério tem `0.01 <= max_score <= 10.00`.
   - A soma dos `max_score` de todos os critérios de um mesmo simpósio **nunca pode ultrapassar `10.00`**.
   - Um simpósio só pode passar de `draft` para `active` quando a soma exata dos seus critérios for `10.00`.
   - Após existir qualquer avaliação registrada no simpósio, é proibido alterar `max_score` ou excluir critérios.
2. **RN02 — Validação Dinâmica das Notas:**
   - Todas as notas dos critérios são obrigatórias na avaliação, com até 2 casas decimais e `0.00 <= nota <= criterion.max_score`, garantindo soma `<= 10.00`.
3. **RN03 — Trava de Distribuição e Auto-Atribuição Consciente:**
   - Avaliadores só acessam ou avaliam trabalhos pertencentes a simpósios ativos aos quais estejam vinculados na tabela pivot `symposium_evaluator`. Caso contrário, `/avaliar/{work:uuid}` e a auto-atribuição retornam HTTP `403`.
   - Em simpósios ativos vinculados ao avaliador, trabalhos atribuídos abrem direto o formulário; ao acessar `/avaliar/{work:uuid}` de um trabalho não atribuído, o sistema exibe modal/card de confirmação com título, apresentadores, botão "Cancelar / Meus Trabalhos" e botão "OK, continuar" com timer regressivo de 5 segundos; ao confirmar, grava o vínculo de forma idempotente com `is_self_assigned = true`. Em simpósios `draft` ou `closed`, mantém o bloqueio HTTP `403` e bloqueia a auto-atribuição no backend.
4. **RN04 — Unicidade e Janela de Edição:**
   - Máximo de 1 avaliação por `(work_id, evaluator_id)`.
   - `draft`: bloqueado para avaliadores; `active`: permite criar/editar; `closed`: somente leitura.
5. **RN05 — Fluxo QR Code (`url.intended`):**
   - URL do trabalho usa `uuid` (`/avaliar/{work:uuid}`). Visitante não autenticado é redirecionado para `/login` e devolvido automaticamente ao formulário `/avaliar/{uuid}` após autenticar.
6. **RN06 — Consolidação da Nota Final:**
   - Média aritmética simples das notas finais dos avaliadores que concluíram a avaliação (sem atribuir `0.00` artificial a trabalhos ainda sem avaliações).

---

## 7. Ambiente de Execução (Docker) e Comandos

Este projeto utiliza PHP 8.4+ via container Docker (`simposio-ufopa-app`). Execute comandos PHP, Artisan, Composer, NPM e Pint dentro do container:

```bash
# Executar suíte de testes
docker exec simposio-ufopa-app php artisan test

# Executar migrations e seeders
docker exec simposio-ufopa-app php artisan migrate --seed

# Compilar assets frontend (Vite + Tailwind v4 + Preline)
docker exec simposio-ufopa-app npm run build

# Verificar/corrigir estilo de código PHP (Laravel Pint)
docker exec simposio-ufopa-app ./vendor/bin/pint --test
```

Toda nova feature ou correção deve ser acompanhada de testes automatizados (`tests/Feature` e/ou `tests/Unit`) e passar integralmente em `php artisan test` antes de finalizar.
