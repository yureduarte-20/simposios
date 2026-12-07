# Changelog (`changlog.md`)

Todas as alterações relevantes deste projeto devem ser obrigatoriamente registradas neste arquivo.

Formato inspirado em [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/), com datas no padrão `YYYY-MM-DD`.

---

## [Não lançado] - 2026-12-07

### Adicionado
- **Planejamento Técnico (`docs/specs`):**
  - Criadas 22 especificações técnicas atômicas ordenadas por dependência (`docs/specs/01-score-arithmetic.md` a `docs/specs/22-demo-seed-and-e2e-validation.md`) cobrindo domínio (notas sem float, simpósios, critérios, trabalhos, atribuições, avaliações, policy), telas administrativas (simpósios, critérios, status, trabalhos, avaliadores, distribuição, QR Codes, ranking), fluxo do avaliador (Meus Trabalhos e formulário `/avaliar/{uuid}`) e validação ponta a ponta.
  - Criado `docs/specs/00-index.md` com ordem de execução, dependências, status, grafo de dependências e decisões de arquitetura pendentes de aprovação.
- **Layout e Navegação (`sidebar`):**
  - Personalizado o componente `resources/views/components/sidebar.blade.php` para o contexto do Sistema de Avaliação de Simpósios com tokens do design system (`bg-canvas`, `bg-surface`, `bg-brand-*`, `text-ink`, `font-display`), navegação condicional por papel via `@role('admin')` (`Painel`, `Simpósios`, `Avaliadores`) e `@role('evaluator')` (`Meus Trabalhos` e orientação de QR Code), suporte a impressão (`print:hidden`) e formulário funcional de logout (`POST /logout`).
  - Atualizado `resources/views/components/application-logo.blade.php` com o emblema geométrico de QR Code acadêmico, `app/View/Components/AppLayout.php` e `resources/views/layouts/app.blade.php` com suporte à prop `$title`, além dos ajustes de tokens em `resources/views/components/dropdown.blade.php` e `resources/views/components/dropdown-link.blade.php`.
  - Alinhadas `resources/views/admin/dashboard.blade.php` e `resources/views/evaluator/works/index.blade.php` (corrigindo o uso de `<x-app-layout>` e `<x-sidebar>`).
  - Criada suíte `tests/Feature/Layout/SidebarTest.php` validando a exibição contextual da sidebar para `admin` e `evaluator`.
- **Console / Gestão de Usuários:**
  - Criado o comando Artisan `app:create-user` em `app/Console/Commands/CreateUserCommand.php` com prompts interativos via `Laravel\Prompts` (`text`, `password` com confirmação e `select` para tipo de usuário entre `admin` e `evaluator`), suporte a execução via opções (`--name`, `--email`, `--password`, `--role`), validação completa, criação transacional (`DB::transaction`) e vinculação de papel via `spatie/laravel-permission` (`assignRole`).
  - Criada suíte `tests/Feature/Console/CreateUserCommandTest.php` cobrindo criação interativa com `select` para `admin` e `evaluator`, criação não interativa via opções e rejeição de papel inválido ou e-mail duplicado.
- **Documentação e Governança:**
  - Criado `AGENTS.md` na raiz do projeto documentando a arquitetura obrigatória (`Rota -> Controller -> View Blade -> Componente Livewire`), o uso de `docs/` como fonte única de verdade (`docs/01-visao-e-casos-de-uso.md`), a gestão de papéis com `spatie/laravel-permission`, as convenções de frontend, as regras de negócio críticas (teto `<= 10.00`, QR Code/RN05, transações) e o fluxo obrigatório de registro em `changlog.md`.
  - Criado `changlog.md` na raiz do projeto para rastreamento contínuo de alterações.
- **Design System (Tailwind CSS v4 + Preline UI v5.1):**
  - Configurados tokens de cores (`brand` esmeralda, `accent` ocre, `canvas`, `surface`, `ink`, `ink-muted`, `line`, `danger`, `success`) e tipografia (`Plus Jakarta Sans` e `Newsreader`) via `@theme` e sobrescrita de tokens Preline em `:root` no arquivo `resources/css/app.css`.
  - Integrado `preline` com auto-inicialização para carregamentos iniciais e navegações Livewire em `resources/js/app.js`.
  - Criados layouts base `resources/views/layouts/guest.blade.php` e `resources/views/layouts/app.blade.php`, além de página de erro amigável `resources/views/errors/403.blade.php`.
- **Autenticação, Autorização e Perfis (`spatie/laravel-permission`):**
  - Configurada a trait `HasRoles` em `app/Models/User.php` (sem coluna `role` manual na tabela `users`).
  - Registrados os aliases de middleware do Spatie (`role`, `permission`, `role_or_permission`) e `redirectUsersTo` por papel em `bootstrap/app.php`.
  - Criados `database/seeders/RoleSeeder.php` (papéis `admin` e `evaluator`) e `database/seeders/UserSeeder.php` (usuários iniciais de teste para desenvolvimento local), integrados ao `database/seeders/DatabaseSeeder.php`.
  - Implementada autenticação completa respeitando `Rota -> Controller -> View Blade -> Livewire`:
    - Rotas em `routes/web.php`: `/`, `/login` (`guest`), `/logout` (`auth`), `/admin/dashboard` (`auth`, `role:admin`) e `/avaliador/trabalhos` (`auth`, `role:evaluator`), sem rota pública `/register`.
    - Controllers `app/Http/Controllers/HomeController.php`, `app/Http/Controllers/AuthController.php`, `app/Http/Controllers/Admin/DashboardController.php` e `app/Http/Controllers/Evaluator/WorkController.php`.
    - Componente Livewire `app/Livewire/Auth/LoginForm.php` com validação em português, opção "Lembrar de mim" (`remember`), `RateLimiter` (5 tentativas por `email + IP`), regeneração de sessão e redirecionamento `intended()` com fallback por role (`admin` / `evaluator`).
    - Views `resources/views/auth/login.blade.php` (Mobile-First), `resources/views/livewire/auth/login-form.blade.php`, `resources/views/admin/dashboard.blade.php` e `resources/views/evaluator/works/index.blade.php`.
- **Testes Automatizados:**
  - Criada suíte `tests/Feature/Auth/AuthenticationTest.php` cobrindo renderização da tela de login, ausência de `/register`, login e redirecionamento por role (`admin` e `evaluator`), bloqueio cruzado `403`, fluxo `url.intended` (RN05), falha por credenciais inválidas, cookie de recaller do "Lembrar de mim", bloqueio por Rate Limiting e invalidação de sessão/token no logout.
  - Atualizado `tests/Feature/ExampleTest.php` para refletir o redirecionamento inicial da raiz `/` para `/login`.
