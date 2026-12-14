# Changelog (`changlog.md`)

Todas as alterações relevantes deste projeto devem ser obrigatoriamente registradas neste arquivo.

Formato inspirado em [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/), com datas no padrão `YYYY-MM-DD`.

---

## [Não lançado] - 2026-12-14

### Adicionado
- **Impersonate reversível de avaliadores pelo administrador:**
  - Criado `App\Services\Auth\ImpersonationManager` para gerenciar início, verificação e reversão da sessão de impersonação (`impersonator_id`, `impersonation_return_url`), impedindo auto-impersonação, impersonação de administradores, impersonação aninhada, impersonação de contas desativadas e open redirect na URL de retorno.
  - Criado `App\Http\Controllers\ImpersonationController` e registradas as rotas `admin.evaluators.impersonate` (`POST /admin/avaliadores/{evaluator}/impersonar`) e `impersonate.leave` (`POST /impersonate/sair`) em `routes/web.php`.
  - Criado o componente `resources/views/components/impersonation-banner.blade.php` e incluído em `resources/views/layouts/app.blade.php` para exibir em todas as telas autenticadas o avaliador atual, o administrador de origem e o botão **Voltar para Admin**.
  - Adicionado o botão **Acessar como** para avaliadores ativos em `resources/views/livewire/admin/evaluators/evaluator-table.blade.php` e `resources/views/livewire/admin/symposia/symposium-evaluators-manager.blade.php`.
  - Adicionada a suíte de testes em `tests/Feature/Auth/ImpersonationTest.php`.

### Alterado
- **Enum `WorkTypePresentation` no atributo `type_presentation` de `Work`:**
  - Adicionado o método auxiliar `label()` em `App\Enums\WorkTypePresentation` e aplicado o cast `'type_presentation' => WorkTypePresentation::class` em `App\Models\Work`, atualizando `normalizedPresentationType()` para retornar `$this->type_presentation?->label()`.
  - Atualizado `App\Actions\Works\SaveWork` para aceitar `WorkTypePresentation|string|null`, normalizar string vazia para `null` e validar os valores permitidos do enum.
  - Atualizado `App\Livewire\Admin\Works\WorkForm` e `resources/views/livewire/admin/works/work-form.blade.php` para validar com `Rule::enum(WorkTypePresentation::class)` e renderizar `<x-select.native>` com as opções do enum (além de `Não informada`).
  - Atualizado `App\Livewire\Admin\Works\WorkTable` e `resources/views/livewire/admin/works/work-table.blade.php` para popular o filtro de modalidade diretamente com `WorkTypePresentation::cases()`.
  - Atualizado `Database\Seeders\HorarioSeed` para mapear a coluna `Modalidade` com `WorkTypePresentation::tryFrom(...)` antes de gravar em `works.type_presentation`.
  - Atualizados os testes em `WorkManagementTest.php`, `SymposiumResultsTest.php`, `RankingPageTest.php`, `ScoreReportTest.php`, `MyWorksTest.php`, `EvaluationFormTest.php` e `WorkModelTest.php`.

## [Não lançado] - 2026-12-11

### Alterado
- **Classificação densa e indicador de empate no Ranking e Relatório de Notas:**
  - Atualizado `App\Services\Results\SymposiumResults::rankResults()` para usar numeração densa contínua (`1º, 1º, 2º...` sem pular posições após empates) e preencher `WorkResult::$isTied`.
  - Exibido o badge **Empate** ao lado da posição empatada em `resources/views/livewire/admin/results/ranking-table.blade.php` e `resources/views/livewire/admin/results/score-report.blade.php`, com testes em `SymposiumResultsTest.php`, `RankingPageTest.php` e `ScoreReportTest.php`.

### Adicionado
- **Seção dedicada de Trabalhos Ausentes no painel de resultados e no relatório de notas:**
  - Adicionado `App\Services\Results\SymposiumResults::absentWorks()` listando trabalhos com `status = absent` ordenados por código/título.
  - Criado o componente `App\Livewire\Admin\Results\AbsentWorksTable` (`resources/views/livewire/admin/results/absent-works-table.blade.php`) embutido em `resources/views/admin/ranking/show.blade.php` para listar os trabalhos ausentes no painel administrativo (sem reinseri-los no ranking principal).
  - Atualizado `App\Livewire\Admin\Results\ScoreReport` (`resources/views/livewire/admin/results/score-report.blade.php`) para exibir a seção dedicada **Trabalhos ausentes** ao final do relatório de notas.
  - Atualizados os testes em `tests/Feature/Admin/ScoreReportTest.php` e `tests/Feature/Admin/RankingPageTest.php`.
- **Modalidade de apresentação (`type_presentation`) e ranking agrupado por modalidade:**
  - Adicionada `type_presentation` em `$fillable` de `App\Models\Work` com o helper `normalizedPresentationType()`, normalização em `App\Actions\Works\SaveWork`, estado padrão em `Database\Factories\WorkFactory` e campo com sugestões (`<datalist>`) em `App\Livewire\Admin\Works\WorkForm` e `resources/views/livewire/admin/works/work-form.blade.php`.
  - Exibida a modalidade via badge Preline (ou `Não informada` quando `null`/vazio) na listagem administrativa de trabalhos (`WorkTable` com filtro por modalidade), nos detalhes do trabalho (`admin/works/show`), nos QR Codes (`admin/works/qrcode` e `admin/qrcodes/print`), na lista `/avaliador/trabalhos` e no cabeçalho de `/avaliar/{work:uuid}`.
  - Adicionado `App\Services\Results\SymposiumResults::rankingByPresentationType()` e atualizados `App\Livewire\Admin\Results\RankingTable` (`ranking-table.blade.php`) e `App\Livewire\Admin\Results\ScoreReport` (`score-report.blade.php`) para agrupar o ranking e o relatório de notas por modalidade, reiniciar a numeração (`1º`, `2º`, `3º`...) em cada grupo, agrupar nulos/vazios em **Sem modalidade informada** ao final e manter trabalhos `absent` excluídos.
  - Atualizados `docs/01-visao-e-casos-de-uso.md`, `docs/der_simposios.puml`, `docs/der_simposios.png` e testes em `WorkManagementTest.php`, `SymposiumResultsTest.php`, `RankingPageTest.php`, `ScoreReportTest.php`, `MyWorksTest.php` e `EvaluationFormTest.php`.
- **Status `active` / `absent` em Trabalhos (Declaração de Ausência):**
  - Criado o enum `App\Enums\WorkStatus`, a migration `database/migrations/2026_12_11_163000_add_status_to_works_table.php` (`status` padrão `'active'` com índice), os scopes `active()`/`absent()` e o helper `isAbsent()` em `App\Models\Work`, além do estado `absent()` em `Database\Factories\WorkFactory`.
  - Criada a action `App\Actions\Works\ChangeWorkStatus` (`markAbsent()` e `reactivate()`), a exceção `EvaluationNotAllowedException::workAbsent()`, as rotas `admin.symposia.works.mark-absent`, `admin.symposia.works.reactivate` e `evaluation.mark-absent`, e os métodos em `WorkController`, `EvaluationController`, `EvaluationPolicy` e `SubmitEvaluation`.
  - Adicionados botões com confirmação para **Declarar Ausente** / **Reativar Trabalho** em `resources/views/admin/works/show.blade.php` e **Apresentador Ausente** em `resources/views/livewire/evaluator/evaluation-form.blade.php` e `resources/views/evaluator/evaluations/show.blade.php`.
  - Bloqueado o lançamento de notas em trabalhos ausentes no formulário e no backend; exibido badge **Ausente** na tabela administrativa e em `resources/views/livewire/evaluator/my-works.blade.php` (desconsiderando ausentes do contador de progresso do avaliador).
  - Atualizado `App\Services\Results\SymposiumResults` e `App\Data\Results\ProgressSummary` para manter o total geral de `totalWorks` (incluindo ausentes), excluir trabalhos `absent` dos cálculos de progresso, distribuição e ranking final, e adicionar card informativo **Trabalhos ausentes** em `resources/views/livewire/admin/results/progress-cards.blade.php`.
  - Atualizados `docs/01-visao-e-casos-de-uso.md`, `docs/der_simposios.puml`, `docs/der_simposios.png` e adicionada suíte de testes em `tests/Feature/WorkAbsenceTest.php`.
- **Contadores de trabalhos avaliados e pendentes nos Resultados:**
  - Adicionados `evaluatedWorks` (sem avaliador pendente) e `pendingWorks` (com avaliador pendente) em `App\Data\Results\ProgressSummary` e `App\Services\Results\SymposiumResults::summary()`.
  - Exibidos os cards **Trabalhos avaliados** e **Trabalhos pendentes** em `resources/views/livewire/admin/results/progress-cards.blade.php`, com cobertura em `tests/Unit/Services/SymposiumResultsTest.php` e `tests/Feature/Admin/RankingPageTest.php`.
- **Quantidade de avaliações realizadas em Meus Trabalhos:**
  - Adicionada contagem `completed_evaluations_count` na consulta de `App\Livewire\Evaluator\MyWorks` e exibida a quantidade de avaliações realizadas por trabalho em `resources/views/livewire/evaluator/my-works.blade.php` (nas abas **Atribuídos a mim** e **Não atribuídos**), com cobertura de teste em `tests/Feature/Evaluator/MyWorksTest.php`.
- **Gerenciamento de avaliadores na tela de detalhes do trabalho (`/admin/simposios/{symposium}/trabalhos/{work}`):**
  - Criado o componente Livewire `App\Livewire\Admin\Works\WorkEvaluatorsManager` e sua view `resources/views/livewire/admin/works/work-evaluators-manager.blade.php`, embutidos em `resources/views/admin/works/show.blade.php` (ocultos na impressão).
  - Permite adicionar avaliadores ativos vinculados ao simpósio (`symposium_evaluator`) e remover atribuições pendentes reutilizando `App\Actions\Assignments\SyncAssignments`, mantendo bloqueio para avaliadores já avaliados e simpósios encerrados.
  - Adicionado teste de feature em `tests/Feature/Admin/WorkShowTest.php`.

### Alterado
  - Atualizada a listagem do avaliador em `App\Livewire\Evaluator\MyWorks` para ordenar os trabalhos por data e horário (`schedule` crescente, mantendo trabalhos sem horário ao final) e adicionado teste em `tests/Feature/Evaluator/MyWorksTest.php`.
- **Formatação brasileira de data e horário (`Work::$casts['schedule'] = 'datetime'`):**
  - Atualizadas as listagens de trabalhos em `resources/views/livewire/evaluator/my-works.blade.php`, `resources/views/livewire/admin/works/work-table.blade.php` e detalhes em `resources/views/admin/works/show.blade.php` para exibir `$work->schedule` no formato `d/m/Y H:i`.
  - Atualizados `App\Livewire\Admin\Works\WorkForm` e `resources/views/livewire/admin/works/work-form.blade.php` para editar `schedule` exclusivamente com `type="datetime-local"` (`Y-m-d\TH:i`) e validação `nullable|date_format:Y-m-d\TH:i`.
  - Atualizados os testes em `tests/Feature/Evaluator/MyWorksTest.php`, `tests/Feature/Admin/WorkManagementTest.php` e `tests/Feature/Admin/WorkShowTest.php`.

### Corrigido
- **`Database\Seeders\HorarioSeed`:**
  - Tratada a conversão de objetos `DateTimeInterface` (`DateTimeImmutable`) retornados pelo `FastExcel` na coluna `Horário`.

## [Não lançado] - 2026-12-10

### Alterado
- **Distribuição restrita a avaliadores vinculados em `symposium_evaluator` (`AssignmentManager`, `SyncAssignments`):**
  - Atualizados `App\Livewire\Admin\Assignments\AssignmentManager` e `resources/views/livewire/admin/assignments/assignment-manager.blade.php` para listar apenas avaliadores vinculados ao simpósio na tabela `symposium_evaluator`, com link para a aba **Avaliadores** quando vazio.
  - Atualizada `App\Actions\Assignments\SyncAssignments` para rejeitar atribuições (`forEvaluator` e `forWork`) para avaliadores sem vínculo prévio em `symposium_evaluator`, sem criar vínculos implícitos.
  - Atualizados os testes em `tests/Feature/Admin/AssignmentManagementTest.php` e `tests/Feature/EndToEnd/SymposiumLifecycleTest.php`.
- **DER e documentação de auto-atribuição (`docs/der_simposios.puml`, `docs/der_simposios.png`, `docs/01-visao-e-casos-de-uso.md`, `AGENTS.md`, `README.md`):**
  - Sincronizado `docs/der_simposios.puml` com as colunas `works.location`, `works.schedule` e `assignments.is_self_assigned` e regerada a imagem `docs/der_simposios.png`.
  - Atualizados `docs/01-visao-e-casos-de-uso.md` (RF05, RF08, RN03, UC04-FA02), `AGENTS.md` e `README.md` para documentar o fluxo de auto-atribuição consciente (`is_self_assigned`) e o destaque visual **Auto-atribuído** nas telas administrativas.
- **Regra de Negócio RN03 e UC04-FA02 (`docs/01-visao-e-casos-de-uso.md`):**
  - Atualizada a **RN03** e o fluxo alternativo **FA02 do UC04** para permitir auto-atribuição consciente pelo avaliador em simpósios com status `active`, mantendo bloqueio padrão `403` para simpósios `draft` e `closed`.
- **Fluxo `/avaliar/{work:uuid}` e testes (`EvaluationController`, `EvaluationFormTest`):**
  - Quando um avaliador ativo acessa trabalho não atribuído em simpósio `active`, `EvaluationController::show` passa a renderizar card/modal de confirmação mobile-first em `resources/views/evaluator/evaluations/show.blade.php` com título, apresentadores, mensagem de alerta, botão **Cancelar / Meus Trabalhos** e botão **OK, continuar** com contagem regressiva de 5 segundos via Alpine.js.
  - Atualizados os testes em `tests/Feature/Evaluator/EvaluationFormTest.php` e `tests/Feature/Policies/EvaluationPolicyTest.php`.

### Adicionado
- **Vínculo Avaliador ↔ Simpósio (`symposium_evaluator`) e listagem em abas na área do avaliador:**
  - Criada a tabela pivot `symposium_evaluator` (`2026_12_10_153500_create_symposium_evaluator_table.php`) e a migration de backfill idempotente (`2026_12_10_153600_backfill_symposium_evaluator_table.php`) vinculando todos os avaliadores existentes aos simpósios existentes via `insertOrIgnore`.
  - Configurados os relacionamentos `Symposium::evaluators()`, `Symposium::hasEvaluator()` e `User::symposiums()`/`symposia()`, além da sincronização automática ao distribuir trabalhos em `App\Actions\Assignments\SyncAssignments` e `DemoSymposiumSeeder`.
  - Adicionado gerenciamento de avaliadores por simpósio no painel Admin (`GET /admin/simposios/{symposium}/avaliadores`, `SymposiumEvaluatorController`, `ManageSymposiumEvaluators`, `SymposiumEvaluatorsManager`, aba em `x-symposium-tabs` e contador em `admin/symposia/show.blade.php`), bloqueando remoção quando houver avaliações concluídas no simpósio.
  - Atualizada a área do avaliador (`App\Livewire\Evaluator\MyWorks` e `resources/views/livewire/evaluator/my-works.blade.php`) para filtrar apenas simpósios ativos vinculados e exibir os trabalhos em 2 abas com contadores: **Atribuídos a mim** e **Não atribuídos**, incluindo indicador de carregamento (`wire:loading`) na troca de abas/busca e alerta em amarelo e negrito na aba **Não atribuídos** (reforçado também em negrito no card de auto-atribuição em `resources/views/evaluator/evaluations/show.blade.php`).
  - Atualizadas `EvaluationPolicy` e `SelfAssignEvaluator` para exigir vínculo do avaliador ao simpósio do trabalho (HTTP `403` quando não vinculado).
  - Atualizados `docs/01-visao-e-casos-de-uso.md`, `AGENTS.md`, `docs/der_simposios.puml`, `docs/der_simposios.png` e adicionados testes em `SymposiumEvaluatorManagementTest.php`, `MyWorksTest.php`, `EvaluationFormTest.php` e `EvaluationPolicyTest.php`.
- **Indicador de auto-atribuição nas telas administrativas de trabalhos e resultados:**
  - Incluído `is_self_assigned` nos resultados de `App\Services\Results\SymposiumResults`, `App\Data\Results\WorkEvaluationDetails` e `App\Data\Results\WorkResult` (sem consultas adicionais) e contagem `self_assigned_count` em `App\Livewire\Admin\Works\WorkTable`.
  - Exibida a badge **Auto-atribuído** junto ao avaliador (concluído e pendente) em `resources/views/admin/works/show.blade.php`, no detalhamento do ranking (`resources/views/livewire/admin/results/ranking-table.blade.php`), no relatório de notas (`resources/views/livewire/admin/results/score-report.blade.php`) e o contador resumido na listagem de trabalhos (`resources/views/livewire/admin/works/work-table.blade.php`).
  - Adicionados testes em `tests/Unit/Services/SymposiumResultsTest.php` e `tests/Feature/Admin/WorkShowTest.php`.
- **Indicador `is_self_assigned` em `assignments`:**
  - Criada a migration `database/migrations/2026_12_10_102500_add_is_self_assigned_to_assignments_table.php` adicionando a coluna booleana `is_self_assigned` (`default(false)`).
  - Atualizados `App\Models\Assignment`, `App\Models\Work`, `App\Models\User`, `Database\Factories\AssignmentFactory` e `App\Actions\Assignments\SelfAssignEvaluator` para marcar `is_self_assigned = true` apenas em vínculos criados por auto-atribuição.
  - Adicionadas verificações em `tests/Feature/Evaluator/EvaluationFormTest.php` e `tests/Feature/Domain/AssignmentModelTest.php`.
- **Auto-atribuição consciente de avaliadores:**
  - Adicionada a action transacional e idempotente `App\Actions\Assignments\SelfAssignEvaluator`, o método `EvaluationPolicy::selfAssign` e a ability `evaluation.self-assign` em `App\Providers\AppServiceProvider`.
  - Adicionada a rota `POST /avaliar/{work:uuid}/auto-atribuir` (`evaluation.self-assign`) protegida por `auth`, `active` e `role:evaluator` em `routes/web.php`.

## [Não lançado] - 2026-12-09

### Adicionado
- **Página administrativa de detalhes do trabalho (`show`):**
  - Criado o DTO `App\Data\Results\WorkEvaluationDetails` e adicionado o método `workDetails()` em `App\Services\Results\SymposiumResults` com *eager loading* completo (área temática, apresentadores, atribuições, avaliadores, avaliações e notas por critério).
  - Registrada a rota scoped `GET /admin/simposios/{symposium}/trabalhos/{work}` (`admin.symposia.works.show`) em `routes/web.php`, implementado o método `show()` em `App\Http\Controllers\Admin\WorkController` e criada a view `resources/views/admin/works/show.blade.php` exibindo metadados do trabalho, apresentadores, resumo de notas, avaliações detalhadas por avaliador com notas por critério, observações e avaliadores pendentes.
  - Adicionados links para a página de detalhes em `resources/views/livewire/admin/works/work-table.blade.php` e `resources/views/livewire/admin/results/ranking-table.blade.php`.
  - Adicionados testes unitários e de feature em `tests/Unit/Services/SymposiumResultsTest.php` e `tests/Feature/Admin/WorkShowTest.php`.
- **Gráficos de distribuição e exportação XLSX na página de resultados:**
  - Adicionados os DTOs `App\Data\Results\DistributionItem` e `App\Data\Results\WorkDistributions` e o método `distributions()` em `App\Services\Results\SymposiumResults` (com *eager loading* de `thematicArea` e fallbacks `Sem área temática` e `Sem local definido`), além de `criterion_id` nos scores de `ranking()` em `App\Data\Results\WorkResult` e `App\Services\Results\SymposiumResults`.
  - Criado o componente Livewire `App\Livewire\Admin\Results\WorkDistributionCharts` e a view `resources/views/livewire/admin/results/work-distribution-charts.blade.php`, integrados com ApexCharts via `resources/js/results-charts.js` (importação dinâmica em `resources/js/app.js` e declaração de `apexcharts` em `package.json`), exibindo os gráficos responsivos **Trabalhos por área temática** e **Trabalhos por local** em `resources/views/admin/ranking/show.blade.php`.
  - Criado o serviço `App\Services\Results\SymposiumResultsExport` utilizando `rap2hpoutre/fast-excel` (`SheetCollection`) para exportar planilha `.xlsx` com as abas **Trabalhos** (`Código`, `Nome do Trabalho`, `Autores`, `Quantidade de Avaliações`, `Nota Final`) e **Avaliações** (`Código`, `Nome do Trabalho`, `Nome do Avaliador`, colunas dinâmicas por critério, `Nota Final` individual e `Observações`), tratando trabalhos sem código/avaliação, autores vazios, critérios sem nota e observações vazias.
  - Adicionada a rota `GET /admin/simposios/{symposium}/ranking/exportar` (`admin.symposia.ranking.export`) em `routes/web.php`, o método `export()` em `App\Http\Controllers\Admin\RankingController` e o botão **Exportar XLSX** em `resources/views/admin/ranking/show.blade.php`.
  - Adicionados testes unitários e de feature em `tests/Unit/Services/SymposiumResultsTest.php`, `tests/Feature/Admin/RankingPageTest.php` e `tests/Feature/Admin/RankingExportTest.php` (cobrindo layout, autorização, casos de borda, leitura das 2 abas do `.xlsx` e contagem constante de consultas sem N+1).
- **Notificação de cadastro de avaliadores e gerador de senha aleatória:**
  - Criada a notificação `App\Notifications\EvaluatorAddedNotification` (canal `mail`) enviando o login (e-mail), a senha inicial, a recomendação de login antecipado com a opção "Lembrar de mim" e o link de acesso ao sistema (`route('login')`).
  - Atualizada a action `App\Actions\Users\CreateEvaluator` para disparar `EvaluatorAddedNotification` ao criar um avaliador.
  - Adicionada a ação `generatePassword()` em `App\Livewire\Admin\Evaluators\EvaluatorForm` e o link **Gerar senha aleatória** em `resources/views/livewire/admin/evaluators/evaluator-form.blade.php`, preenchendo e exibindo automaticamente os campos de senha e confirmação.
  - Adicionados testes de feature em `tests/Feature/Admin/EvaluatorManagementTest.php` cobrindo o envio da notificação na criação, a ausência de envio na edição e a geração de senha aleatória.

## [Não lançado] - 2026-12-08

### Adicionado
- **Critérios de avaliação no `WorkSeeder` (`database/seeders/WorkSeeder.php`):**
  - Adicionada a criação dos 6 critérios de avaliação do SICABAM via `App\Models\Criterion` somando exatamente `10,00` pontos (`2.00`, `1.00`, `1.00`, `2.00`, `2.00`, `2.00`) com `display_order` sequencial.
- **Local e horário opcionais em Trabalhos (`works`):**
  - Adicionadas as colunas opcionais `location` (`VARCHAR(150)`) e `schedule` (`VARCHAR(100)`) diretamente na migration `database/migrations/2026_12_07_203500_create_works_table.php`.
  - Atualizados `App\Models\Work`, `App\Actions\Works\SaveWork` (incluindo normalização de `thematic_area_id` vazio para `null`) e `Database\Factories\WorkFactory` para persistir e normalizar `location` e `schedule`.
  - Adicionados os campos opcionais **Local** e **Horário** no formulário administrativo de criação e edição de trabalhos (`App\Livewire\Admin\Works\WorkForm` e `resources/views/livewire/admin/works/work-form.blade.php`), além da exibição resumida em `resources/views/livewire/admin/works/work-table.blade.php`.
  - Exibidos local e horário na listagem de trabalhos do avaliador (`App\Livewire\Evaluator\MyWorks` e `resources/views/livewire/evaluator/my-works.blade.php`), incluindo suporte à busca por local.
  - Adicionados testes de feature em `tests/Feature/Admin/WorkManagementTest.php` e `tests/Feature/Evaluator/MyWorksTest.php`.

### Alterado
- **Fontes Locais (`public/fonts/`):**
  - Baixados os 7 arquivos `.woff2` das famílias `Newsreader` (500, 600) e `Plus Jakarta Sans` (400, 500, 600, 700) para `public/fonts/` e atualizadas as URLs em `public/fonts/font.css` para caminhos locais (`./*.woff2`).
  - Atualizado `resources/views/layouts/guest.blade.php` para carregar `asset('fonts/font.css')` localmente em vez de depender do Google Fonts externo.
- **Documentação (`README.md`):**
  - Reorganizado `README.md` com visão geral, resumo de funcionalidades por perfil, stack/arquitetura, seção dedicada ao DER (`docs/der_simposios.png` e `docs/der_simposios.puml`), instruções de ambiente local, comando `app:create-user`, configuração de `APP_URL` para QR Codes e links para a documentação do projeto.
- **Modelo de Dados / DER (`docs/der_simposios.puml` e `docs/der_simposios.png`):**
  - Sincronizado `docs/der_simposios.puml` com todas as migrations atuais: removida a coluna legada `users.role`, adicionadas `users.email_verified_at` e as tabelas do `spatie/laravel-permission` (`roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`), ajustado `symposia.status` (`VARCHAR(20)`), documentados índices (`is_active`, `(symposium_id, display_order)`, `(work_id, is_main)`, `evaluator_id`) e corrigida a cardinalidade opcional `thematic_areas |o--o{ works`.
  - Regerada a imagem `docs/der_simposios.png` via PlantUML.

## [Não lançado] - 2026-12-07

### Alterado
- **Redirecionamento após avaliação:** após salvar com sucesso, o avaliador retorna a `/avaliador/trabalhos` e recebe a nota registrada como mensagem de sucesso; submissões inválidas permanecem no formulário.

### Adicionado
- **Relatório imprimível de notas:** criada a rota administrativa `admin.symposia.score-report` com todos os trabalhos, nomes de todos os autores, notas por avaliador e critério, observações, totais individuais e média final; trabalhos sem avaliação aparecem como aguardando. O relatório reutiliza `SymposiumResults` e tem layout A4 com controles ocultos na impressão.
- **Catálogo de áreas temáticas por simpósio:** normalizada a coluna textual em `thematic_areas` e `works.thematic_area_id` nullable, com backfill legado, unicidade por simpósio após trim/espaços/caixa e relações Eloquent. Formulário de trabalho agora usa select Preline e link alinhado à direita para modal de criação acessível, que seleciona a nova área sem submeter o trabalho; tabela filtra/busca pelo nome. Atualizados seeder, factories, testes, visão, DER e specs 06/13.
- **Dados de demonstração e fluxo integrado (Spec 22 — UC01–UC06):** criado `DemoSymposiumSeeder`, protegido para ambiente local e idempotente, com simpósios active/draft/closed, critérios, trabalhos, avaliadores, distribuição e avaliações; adicionado `SymposiumLifecycleTest` cobrindo cadastro, configuração, intended login, avaliação, ranking e encerramento. Atualizados README e AGENTS.md com credenciais locais e configuração de `APP_URL`.
- **Dashboard e ranking administrativo (Spec 21 — RF08, UC06):** substituído o placeholder do dashboard por visão Livewire dos simpósios com progresso, atalhos e estado vazio; adicionada a rota `admin.symposia.ranking` com cards de resumo, progresso por avaliador e ranking detalhado expansível/imprimível, reutilizando `SymposiumResults` e `StatusActions`. Cobertura inclui médias/nulos/detalhes, autorização e encerramento.
- **Consolidação de resultados (Spec 20 — RN06, RF08, UC06):** criados os DTOs readonly `ProgressSummary`, `WorkResult` e `EvaluatorProgress` e o serviço `SymposiumResults` para resumo, ranking e progresso; médias usam `Decimal::average()`/`BigDecimal`, trabalhos sem avaliação ficam sem nota, empates compartilham posição e relações carregadas em lote evitam N+1. Cobertura inclui percentuais, `3/4`, detalhes por critério, empates e consultas constantes.
- **Impressão em lote de QR Codes (Spec 19 — RF06, RNF05, UC02):** criada a rota administrativa e página A4 sem sidebar, com cartões SVG limitados ao simpósio, impressão 2 colunas, `break-inside-avoid`, barra `print:hidden` e estado vazio com link para cadastrar trabalho; adicionados atalho e testes de escopo/conteúdo/acesso.
- **QR Code individual de trabalho (Spec 18 — RF06, UC02):** adicionada a dependência `simplesoftwareio/simple-qrcode` e o serviço `WorkQrCodeGenerator`, que codifica a rota absoluta `evaluation.show` com UUID em SVG local. Criados endpoints scoped de visualização/download com headers de anexo, link por trabalho e documentação de `APP_URL`; testes cobrem conteúdo SVG, isolamento e ausência de HTTP externo.
- **Formulário de avaliação por QR Code (Spec 17 — RF07, RN02–RN05, UC04):** criada a rota `GET /avaliar/{work:uuid}` (`evaluation.show`), protegida por autenticação, atividade da conta e role `evaluator`; adicionados `EvaluationController` e `EvaluationForm` com autorização renovada em cada renderização/submissão, integração com `SubmitEvaluation`, edição sem duplicidade, notas em centésimos no Alpine e estados draft/active/closed. Atualizadas a página 403, a rota dos cartões em Meus Trabalhos e os testes de intended, autorização, validação e renderização.
- **Meus Trabalhos do Avaliador (Spec 16 — RF07, UC05):** substituído o placeholder por `App\Livewire\Evaluator\MyWorks`, com trabalhos atribuídos ao usuário autenticado filtrados por simpósios ativos, agrupamento, busca, resumo pendente/avaliado, notas em `BigDecimal` e estado vazio. Eager loading de trabalho, simpósio, apresentadores e avaliação evita N+1; adicionados testes de escopo, busca, estado e contagem constante de consultas.

### Adicionado
- **Ciclo de vida de simpósios e travas de critérios (Spec 12 — RN01, RN04, UC01, UC06):** criadas as ações `ChangeSymposiumStatus`, a exceção `InvalidStatusTransitionException`, o serviço `CriteriaLock` e o componente Livewire `StatusActions`; ativação agora exige orçamento exato de `10,00`, encerramento aplica modo somente leitura e mutações estruturais de critérios compartilham lock transacional da linha do simpósio. Atualizados `routes/web.php`, `app/Livewire/Admin/Criteria/CriteriaManager.php` e `resources/views/admin/symposia/show.blade.php`.
- **Administração de trabalhos e apresentadores (Spec 13 — RF03, UC02):** criadas as rotas scoped e páginas Blade/Livewire de listagem e edição; ações `SaveWork`/`DeleteWork` sincronizam apresentadores em transação, mantêm UUID imutável e impedem exclusão de trabalho avaliado. Adicionada cobertura de busca/filtro, validação de apresentador, código único e escopo.
- **Administração de avaliadores (Spec 14 — RF04, UC03):** criadas telas e rotas para cadastro, edição e desativação/reativação por role Spatie; ação compartilhada `CreateUser` usada por `CreateEvaluator` e pelo comando `app:create-user`; e-mails normalizados/únicos e atribuições preservadas na desativação.
- **Distribuição administrativa (Spec 15 — RF05, UC03, FA01):** criada a tela Livewire com modos por avaliador e por trabalho, busca e resumo de contagens; `SyncAssignments` valida escopo, papel/atividade e status, rejeita remoções de atribuições avaliadas e reverte a operação integralmente.
- **Testes e documentação (Specs 12–15):** adicionadas suítes `ChangeSymposiumStatusTest`, `CriteriaLockTest`, `WorkManagementTest`, `EvaluatorManagementTest` e `AssignmentManagementTest`; atualizados `docs/specs/00-index.md` e critérios de aceite das specs 12–15; `phpunit.xml` define `APP_KEY` para testes.

### Adicionado
- **Administração / Critérios de Avaliação (Spec 11 — RF02, RN01, UC01):**
  - Registrada a rota `GET /admin/simposios/{symposium}/criterios` (`admin.symposia.criteria.index`) em `routes/web.php` apontando para `App\Http\Controllers\Admin\CriterionController`, ativando automaticamente a aba **Critérios** em `symposium-tabs.blade.php`.
  - Criado o componente Livewire `App\Livewire\Admin\Criteria\CriteriaManager` (`app/Livewire/Admin/Criteria/CriteriaManager.php` e `resources/views/livewire/admin/criteria/criteria-manager.blade.php`) com indicador de orçamento até `10,00` (sem `float`), CRUD inline validado por `WithinCriteriaBudget`, reordenação (`move`), confirmação de exclusão e modo somente leitura para simpósios `closed`.
  - Criada a view `resources/views/admin/criteria/index.blade.php` e a suíte `tests/Feature/Admin/CriteriaManagementTest.php`; atualizados `docs/specs/11-admin-criteria-management.md` e `docs/specs/00-index.md`.
- **Administração / Simpósios (Spec 10 — RF01, UC01):**
  - Registradas as rotas `/admin/simposios`, `/admin/simposios/novo`, `/admin/simposios/{symposium}` e `/admin/simposios/{symposium}/editar` em `routes/web.php` apontando para `App\Http\Controllers\Admin\SymposiumController` (sem Livewire full-page).
  - Criados os componentes Livewire `App\Livewire\Admin\Symposia\SymposiumTable` (busca por nome/edição, filtro por status, ordenação por `start_date desc`, paginação e estado vazio) e `App\Livewire\Admin\Symposia\SymposiumForm` (criação em `draft`, edição e bloqueio somente leitura para simpósios `closed`).
  - Criados `resources/views/components/symposium-tabs.blade.php` e as views `resources/views/admin/symposia/{index,create,edit,show}.blade.php`, adicionado `badgeVariant()` em `App\Enums\SymposiumStatus` e `<x-flash />` em `resources/views/layouts/app.blade.php`.
  - Criada a suíte `tests/Feature/Admin/SymposiumManagementTest.php`; atualizados `docs/specs/10-admin-symposia-crud.md` e `docs/specs/00-index.md`.
- **Autorização / EvaluationPolicy (Spec 09 — RNF03, RN03, RN04):**
  - Criada `App\Policies\EvaluationPolicy` (`app/Policies/EvaluationPolicy.php`) com os métodos `view()` (exige usuário ativo, role `evaluator` e atribuição em `assignments`) e `submit()` (exige `view` e simpósio com status `active`), retornando `Response::deny(...)` com mensagens amigáveis em português.
  - Registradas as abilities `evaluation.view` e `evaluation.submit` no `Gate` em `app/Providers/AppServiceProvider.php`.
  - Criada a suíte `tests/Feature/Policies/EvaluationPolicyTest.php`; atualizados `docs/specs/09-evaluation-authorization-policy.md` e `docs/specs/00-index.md`.
- **Domínio / Avaliações e Submissão (Spec 08 — RN02, RN04, RNF02, RNF04):**
  - Criadas as migrations `database/migrations/2026_12_07_205500_create_evaluations_table.php` (`assignment_id` único, `total_score` `DECIMAL(4,2)`) e `database/migrations/2026_12_07_205600_create_evaluation_scores_table.php` (`unique(evaluation_id, criterion_id)`, `score` `DECIMAL(4,2)`) com constraints `CHECK` no PostgreSQL.
  - Criados os models `App\Models\Evaluation` e `App\Models\EvaluationScore` (casts `BigDecimalCast`), adicionada a relação `evaluation()` em `Assignment` e o método `hasEvaluations()` em `Symposium`, além das factories `EvaluationFactory` e `EvaluationScoreFactory`.
  - Criada a exceção `App\Exceptions\EvaluationNotAllowedException` e a ação transacional `App\Actions\Evaluations\SubmitEvaluation` validando todos os critérios do simpósio em `Brick\Math\BigDecimal` e persistindo/atualizando avaliação e notas em `DB::transaction()`.
  - Criada a suíte `tests/Feature/Actions/SubmitEvaluationTest.php`; atualizados `docs/specs/08-evaluations-domain-and-submission.md` e `docs/specs/00-index.md`.
- **Domínio / Distribuição de Trabalhos (Spec 07 — RF05, RN03, RN04):**
  - Criada a migration `database/migrations/2026_12_07_204500_create_assignments_table.php` com `unique(['work_id', 'evaluator_id'])`, cascade na exclusão do trabalho e restrict na exclusão do avaliador.
  - Criado o model `App\Models\Assignment` (`app/Models/Assignment.php`) com `work()`, `evaluator()`, scope `forEvaluator()` e helper `Assignment::exists()`, além das relações `assignments()`/`evaluators()` em `Work` e `assignments()`/`assignedWorks()` em `User`, e da factory `Database\Factories\AssignmentFactory`.
  - Criada a suíte `tests/Feature/Domain/AssignmentModelTest.php`; atualizados `docs/specs/07-assignments-domain.md` e `docs/specs/00-index.md`.
- **Domínio / Trabalhos e Apresentadores (Spec 06 — RF03, UC02):**
  - Criadas as migrations `database/migrations/2026_12_07_203500_create_works_table.php` (`uuid` único, `unique(symposium_id, code)`) e `database/migrations/2026_12_07_203600_create_presenters_table.php`.
  - Criados os models `App\Models\Work` (geração automática e imutabilidade do `uuid`, relações `symposium()`, `presenters()`, `mainPresenter()` e accessor `presenter_names`) e `App\Models\Presenter`, além da relação `works()` em `App\Models\Symposium` e das factories `WorkFactory` (criando apresentador principal padrão) e `PresenterFactory`.
  - Criada a suíte `tests/Feature/Domain/WorkModelTest.php`; atualizados `docs/specs/06-works-and-presenters-domain.md` e `docs/specs/00-index.md`.
- **Domínio / Critérios e Orçamento (Spec 05 — RF02, RN01, RNF04):**
  - Criada a migration `database/migrations/2026_12_07_202500_create_criteria_table.php` com `max_score` (`DECIMAL(4,2)`), `display_order` e constraint `CHECK (max_score BETWEEN 0.01 AND 10.00)` no PostgreSQL.
  - Criado o model `App\Models\Criterion` (`app/Models/Criterion.php`) usando `BigDecimalCast`, a factory `Database\Factories\CriterionFactory` e adicionada a relação ordenada `criteria()` em `App\Models\Symposium`.
  - Criados o serviço `App\Services\Criteria\CriteriaBudget` (`allocated`, `remaining`, `canAllocate`, `isComplete`, `nextDisplayOrder` operando em `Brick\Math\BigDecimal`) e a regra de validação `App\Rules\WithinCriteriaBudget`.
  - Criadas as suítes `tests/Unit/Services/CriteriaBudgetTest.php` e `tests/Feature/Domain/CriterionModelTest.php`; atualizados `docs/specs/05-criteria-domain-and-budget.md` e `docs/specs/00-index.md`.
- **UI Kit / Componentes Blade (Spec 04):**
  - Criados os componentes `resources/views/components/page-header.blade.php`, `badge.blade.php` (variantes `neutral`, `brand`, `accent`, `success`, `danger`), `empty-state.blade.php` e `flash.blade.php`.
  - Criada suíte de testes `tests/Feature/Components/UiKitTest.php` validando a renderização dos componentes e estados de erro.
  - Marcada a spec `04` como concluída em `docs/specs/00-index.md` e seus critérios em `docs/specs/04-ui-kit-alignment.md`.

### Alterado
- **Alinhamento Visual dos Componentes Existentes (Spec 04):**
  - Removidas todas as classes legadas `dark:*` e textos em inglês dos componentes em `resources/views/components` (`input.blade.php`, `select/index.blade.php`, `select/native.blade.php`, `button/index.blade.php`, `button/outline.blade.php`, `alert.blade.php`, `toast.blade.php`, `confirm-dialog.blade.php`, `switch.blade.php`, `errors.blade.php`), aplicando os tokens de `resources/css/app.css`, atributos acessíveis (`role="alert"`, `aria-invalid`, `min-h-11`, `text-base`) e correções de markup/eventos.
  - Atualizado `resources/js/custom-components.js` para usar as cores do design system no `toast` (`bg-ink`, `bg-brand-600`, `bg-accent-600`, `bg-danger`) sem classes `dark:*`.
- **Domínio / Status de Usuários (Spec 03 — RF04):**
  - Criada a migration `database/migrations/2026_12_07_201500_add_is_active_to_users_table.php` adicionando `is_active` (default `true`, indexado) em `users`.
  - Atualizado `app/Models/User.php` com cast `is_active => boolean`, proteção contra mass assignment e scopes `active()` e `evaluators()`, além do estado `inactive()` em `database/factories/UserFactory.php`.
  - Criado o middleware `app/Http/Middleware/EnsureUserIsActive.php`, registrado com alias `active` em `bootstrap/app.php` e aplicado às rotas protegidas de `/admin/*` e `/avaliador/*` em `routes/web.php`.
  - Atualizado `app/Livewire/Auth/LoginForm.php` para bloquear login de usuários inativos (sem consumir tentativa extra do rate limiter) e exibir erros de sessão redirecionados pelo middleware.
  - Criada a suíte `tests/Feature/Auth/InactiveUserTest.php` e atualizados os arquivos `docs/specs/03-user-active-status.md` e `docs/specs/00-index.md`.

### Alterado
- **Padrão Decimal com `Brick\Math\BigDecimal` (Spec 01 — RNF04, RN01, RN02, RN06):**
  - Declarado `brick/math` (`^0.14.8`) como dependência direta em `composer.json`.
  - Substituído o wrapper customizado por uso direto de `Brick\Math\BigDecimal` com o cast Eloquent `App\Casts\BigDecimalCast` (`app/Casts/BigDecimalCast.php`) e o utilitário estático `App\Support\Decimal` (`app/Support/Decimal.php`) para parsing/formatação pt-BR e agregações seguras (`sum`, `average` com `RoundingMode::HalfUp`).
  - Substituídos os testes unitários por `tests/Unit/Support/DecimalTest.php` e `tests/Unit/Casts/BigDecimalCastTest.php`.
  - Atualizada toda a documentação do projeto (`AGENTS.md`, `docs/01-visao-e-casos-de-uso.md`, `docs/specs/00-index.md`, `01-score-arithmetic.md`, `05-criteria-domain-and-budget.md`, `08-evaluations-domain-and-submission.md`, `11-admin-criteria-management.md`, `17-evaluator-evaluation-form.md`, `20-results-consolidation-service.md` e `22-demo-seed-and-e2e-validation.md`) para refletir `Brick\Math\BigDecimal`.

### Removido
- Removidas as classes `App\Support\Score` (`app/Support/Score.php`), `App\Casts\ScoreCast` (`app/Casts/ScoreCast.php`) e seus testes `ScoreTest.php` e `ScoreCastTest.php` em favor de `Brick\Math\BigDecimal`.

### Adicionado
- **Domínio / Simpósios (Spec 02 — RF01, RN04):**
  - Criado o enum `App\Enums\SymposiumStatus` (`app/Enums/SymposiumStatus.php`) com os casos `Draft`, `Active` e `Closed` e helpers `label()`, `acceptsEvaluations()` e `isReadOnly()`.
  - Criada a migration `database/migrations/2026_12_07_195500_create_symposia_table.php` com `CHECK` constraints no PostgreSQL (`end_date >= start_date` e valores permitidos de `status`).
  - Criados o model `App\Models\Symposium` (`app/Models/Symposium.php`) com proteção de `status` contra mass assignment e scopes `active()`/`withStatus()`, e a factory `Database\Factories\SymposiumFactory` (`database/factories/SymposiumFactory.php`).
  - Criados os testes `tests/Unit/Enums/SymposiumStatusTest.php` e `tests/Feature/Domain/SymposiumModelTest.php`; marcados os critérios de aceite de `docs/specs/02-symposium-domain.md` e status concluído em `docs/specs/00-index.md`.
- **Domínio / Aritmética de Notas (Spec 01 — RNF04, RN01, RN02, RN06):**
  - Criado o value object imutável `App\Support\Score` (`app/Support/Score.php`) operando exclusivamente em centésimos inteiros (sem `float`), com parsing (`fromString`, `isValidString`), operações (`add`, `subtract`, `sum`, `average` com arredondamento *half-up* e `null` para lista vazia), comparações e formatação (`toDecimalString`, `format` pt-BR).
  - Criado o cast Eloquent `App\Casts\ScoreCast` (`app/Casts/ScoreCast.php`) para conversão bidirecional segura entre `DECIMAL(4,2)` e `Score`.
  - Criados os testes unitários `tests/Unit/Support/ScoreTest.php` e `tests/Unit/Casts/ScoreCastTest.php` e marcada a spec `01` como concluída em `docs/specs/00-index.md`.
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
