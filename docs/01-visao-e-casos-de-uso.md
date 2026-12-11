# Documento de Visão e Especificação de Casos de Uso
## Sistema de Avaliação de Trabalhos Acadêmicos em Simpósios

**Versão:** 1.0 (MVP — Sprint 48h)  
**Stack Principal:** PHP 8.2+ / Laravel 11+ / Livewire / Alpine.js / Tailwind CSS 4 - Preline V5.1 / PostgreSQL (ou MySQL)  
**Público-alvo do Documento:** Desenvolvedores e Agentes de IA (ex: Antigravity)

---

## 1. Visão Geral do Projeto

### 1.1 Propósito
O Sistema de Avaliação de Simpósios tem como objetivo digitalizar, padronizar e agilizar o processo de avaliação presencial de trabalhos acadêmicos (pôsteres, banners e apresentações orais) em eventos científicos. O sistema substitui fichas de papel e planilhas manuais por um fluxo baseado em **QR Code**, no qual o avaliador aponta a câmera do celular para o código do apresentador e lança as notas dos critérios diretamente em uma interface mobile-first.

### 1.2 Escopo do MVP (Entrega em 2 Dias)
O sistema deve entregar de ponta a ponta o ciclo de vida de um simpósio:
1. Cadastro e gerenciamento de Simpósios.
2. Definição de Critérios de Avaliação por simpósio, com nota máxima individual por critério e teto global de `10,00` pontos.
3. Cadastro de Trabalhos Acadêmicos com informações básicas dos apresentadores e vinculação ao simpósio.
4. Cadastro de Usuários Avaliadores.
5. Distribuição explícita de trabalhos para avaliadores feita pelo Administrador.
6. Emissão de QR Codes (individual e em lote para impressão) vinculados a cada trabalho.
7. Avaliação presencial via leitura de QR Code em interface otimizada para dispositivos móveis.
8. Acompanhamento de progresso das avaliações e consolidação de notas/ranking final.

### 1.3 Fora de Escopo (Não Implementar no MVP)
Para garantir a entrega em 48 horas, as seguintes funcionalidades estão explicitamente **excluídas** desta versão:
*   Portal de submissão de trabalhos pelos próprios autores/apresentadores.
*   Cadastro público (auto-registro) de avaliadores ou apresentadores.
*   Login social (Google, Gov.br, OAuth).
*   Envio automático de e-mails ou geração de certificados em PDF.
*   Publicação de anais do evento ou upload de arquivos PDF dos artigos.

---

## 2. Premissas Técnicas para Desenvolvimento

*   **Arquitetura:** Monólito Laravel utilizando Blade + Livewire + Alpine.js + Tailwind CSS.
*   **Banco de Dados:** Relacional (PostgreSQL ou MySQL), utilizando `DECIMAL(4,2)` para armazenamento de notas e `max_score` (nunca `FLOAT`, para evitar erros de arredondamento na soma de `10.00`).
*   **Geração de QR Code:** Realizada localmente no servidor via biblioteca PHP (ex: `simplesoftwareio/simple-qrcode` ou `chillerlan/php-qrcode`), sem dependência de APIs externas.
*   **Experiência do Usuário (UX):**
    *   **Painel Administrativo (`admin`):** Layout focado em desktop com tabelas, filtros e ações rápidas.
    *   **Área do Avaliador (`evaluator`):** Layout estritamente **Mobile-First**, com campos numéricos amplos (`inputmode="decimal"`), botões grandes e feedback visual imediato da soma das notas.
*   **Identificação de Trabalhos na URL:** Todo trabalho possui um `uuid` (UUID v4) gerado automaticamente na criação. A URL do QR Code utiliza exclusivamente o `uuid` (`/avaliar/{uuid}`), evitando enumeração sequencial de IDs.

---

## 3. Perfis de Usuário (Atores)

| Perfil (`role`) | Autenticação | Responsabilidades Principais |
| :--- | :---: | :--- |
| **Administrador (`admin`)** | Sim (E-mail e Senha) | Gerencia simpósios, critérios de avaliação, trabalhos, apresentadores, avaliadores, distribuição de trabalhos, emissão de QR Codes e visualização de relatórios/ranking. |
| **Avaliador (`evaluator`)** | Sim (E-mail e Senha) | Visualiza os trabalhos atribuídos a ele e realiza a avaliação presencial acessando o formulário via QR Code ou lista pessoal. |
| **Apresentador** | Não possui conta | Entidade de dados vinculada ao Trabalho. Recebe o QR Code gerado pelo administrador para exibir durante sua apresentação. |

---

## 4. Requisitos Funcionais (RF)

### RF01 — Gestão de Simpósios
*   O Administrador deve poder criar, listar, visualizar, editar e alterar o status de simpósios.
*   Campos do Simpósio: `name` (nome do evento), `edition` (edição/ano), `start_date`, `end_date`, `description` (opcional) e `status` (`draft` / Rascunho, `active` / Ativo, `closed` / Encerrado).

### RF02 — Gestão de Critérios de Avaliação
*   O Administrador deve poder criar, listar, editar e remover critérios vinculados a um simpósio específico.
*   Cada critério possui:
    *   `name`: Nome do critério (ex: *Coerência*, *Domínio no Assunto*, *Metodologia*, *Apresentação Visual*).
    *   `description`: Orientação opcional para o avaliador.
    *   `max_score`: Nota máxima individual do critério, definindo a faixa de avaliação de `0.00` até `max_score` (ex: *Coerência: 0 até 2.0*, *Domínio no Assunto: 0 até 3.0*).
    *   `order`: Ordem de exibição no formulário de avaliação.

### RF03 — Gestão de Trabalhos e Apresentadores
*   O Administrador deve poder criar, listar, editar e remover trabalhos vinculados a um simpósio.
*   Campos do Trabalho: `symposium_id`, `uuid` (gerado automaticamente), `code` (código identificador opcional, ex: `TRB-014`), `title` (título do trabalho), `presenter_name` (nome do apresentador principal ou lista de apresentadores), `presenter_email` (opcional), `presenter_institution` (opcional), `thematic_area_id` (opcional, relacionado ao catálogo de áreas temáticas do simpósio), `location` (opcional), `schedule` (opcional), `type_presentation` (modalidade de apresentação opcional, ex: *Comunicação Oral*, *Banner / Pôster*) e `status` (`active` / `absent`, padrão `active`). O administrador seleciona uma área existente ou cria uma nova sem sair do formulário do trabalho.
*   O Administrador pode declarar um trabalho como **Ausente** (`absent`) ou reativá-lo (`active`) diretamente na página de detalhes do trabalho (exceto em simpósios encerrados).

### RF04 — Gestão de Avaliadores
*   O Administrador deve poder cadastrar, listar, editar e desativar usuários com perfil `evaluator`.
*   Campos básicos: `name`, `email`, `password` (definida pelo admin no cadastro) e `role = evaluator`.

### RF05 — Distribuição de Avaliações (Alocação)
*   O Administrador deve poder vincular quais avaliadores participam de cada simpósio (`symposium_evaluator`) na aba **Avaliadores** do simpósio e atribuir quais trabalhos cada avaliador irá aferir dentro do simpósio.
*   O relacionamento entre Simpósios e Avaliadores é **N:N** (`symposium_evaluator`) e o relacionamento de atribuição entre Trabalhos e Avaliadores também é **N:N** (um trabalho pode ser avaliado por múltiplos avaliadores e um avaliador pode aferir múltiplos trabalhos).
*   A interface deve permitir atribuir trabalhos selecionando por avaliador ou selecionando por trabalho, além de gerenciar quem está vinculado ao simpósio.
*   Em simpósios com status `active`, o avaliador vinculado ao simpósio também pode confirmar auto-atribuição consciente via QR Code/URL ou pela aba **Não atribuídos**, registrada em `assignments` com `is_self_assigned = true`.

### RF06 — Emissão de QR Code
*   O sistema deve gerar um QR Code único para cada trabalho apontando para a URL absoluta `/avaliar/{trabalho_uuid}`.
*   O Administrador deve poder:
    *   Visualizar o QR Code individualmente na tela e baixá-lo (SVG ou PNG).
    *   Acessar uma página formatada para impressão em lote (CSS `@media print`) contendo os QR Codes de todos os trabalhos de um simpósio, acompanhados do código, título do trabalho e nome do apresentador.

### RF07 — Avaliação de Trabalho via QR Code
*   Ao escanear o QR Code de um trabalho, o Avaliador autenticado é levado diretamente ao formulário de avaliação daquele trabalho.
*   O formulário deve exibir:
    *   Cabeçalho com o nome do simpósio, código/título do trabalho e nome do(s) apresentador(es).
    *   Lista ordenada de critérios do simpósio, indicando explicitamente a faixa permitida de cada um (ex: `Coerência (0,00 a 2,00)`).
    *   Campo opcional de observações gerais (`comments`).
    *   Indicador em tempo real da soma parcial/final das notas digitadas (ex: `Total: 8,50 / 10,00`).
*   Enquanto o simpósio e o trabalho estiverem com status `active`, o Avaliador autenticado e vinculado ao simpósio pode declarar o trabalho como **Ausente** (`Apresentador Ausente`) mediante confirmação em modal, bloqueando imediatamente o lançamento de notas para aquele trabalho.
*   O Avaliador também deve possuir uma tela inicial ("Meus Trabalhos") listando todos os trabalhos atribuídos a ele, com indicação visual de status (`Pendente`, `Avaliado` ou `Ausente`) e atalho para abrir o formulário caso a câmera falhe.

### RF08 — Acompanhamento e Ranking Final
*   O Administrador deve visualizar um painel de acompanhamento por simpósio contendo:
    *   Total de trabalhos cadastrados.
    *   Total de avaliações distribuídas vs. avaliações concluídas (percentual de progresso).
    *   Lista de avaliadores com quantidade de avaliações pendentes e concluídas.
*   Trabalhos declarados como **Ausente** (`status = absent`) são excluídos dos cálculos de progresso (total de trabalhos ativos, atribuições esperadas, avaliações pendentes e percentual de conclusão) e não aparecem no **Ranking de Trabalhos**, evitando distorção nas métricas e na classificação final (exibindo-se apenas um contador informativo de trabalhos ausentes).
*   A listagem de trabalhos, os detalhes do trabalho, o ranking expandido e o relatório imprimível de notas devem destacar visualmente vínculos e avaliações com `is_self_assigned = true` (**Auto-atribuído**).

---

## 5. Regras de Negócio (RN)

### RN01 — Nota Máxima por Critério e Teto Global de 10,00 Pontos
*   Cada critério de avaliação possui uma nota máxima individual (`max_score`) que deve obedecer ao intervalo `0.01 <= max_score <= 10.00`.
*   A soma dos valores de `max_score` de todos os critérios pertencentes ao mesmo simpósio **nunca pode ultrapassar `10.00`**.
    *   Ao tentar criar ou editar um critério cujo valor faça a soma total do simpósio superar `10.00`, o backend deve rejeitar a operação e retornar mensagem de validação informando o saldo restante disponível.
*   **Exemplo de configuração válida:**
    *   Coerência: `0.00` a `2.00` (`max_score = 2.00`)
    *   Domínio no Assunto: `0.00` a `3.00` (`max_score = 3.00`)
    *   Metodologia: `0.00` a `3.00` (`max_score = 3.00`)
    *   Apresentação Visual: `0.00` a `2.00` (`max_score = 2.00`)
    *   **Soma total dos critérios:** `10.00`
*   **Trava de Ativação:** Um simpósio só pode ter seu status alterado de `draft` para `active` quando a soma exata de `max_score` dos seus critérios for igual a `10.00`.
*   **Integridade Pós-Avaliação:** Caso já exista alguma avaliação registrada em um simpósio, o sistema deve bloquear a edição de `max_score` ou a exclusão de critérios daquele simpósio para não corromper as notas já lançadas.

### RN02 — Validação Dinâmica das Notas na Avaliação
*   Para cada critério exibido no formulário de avaliação, a nota lançada pelo avaliador deve respeitar estritamente `0.00 <= nota <= criterio.max_score`.
*   As notas aceitam até 2 casas decimais (ex: `1.5`, `2.25`, `3.00`).
*   Todos os critérios do simpósio são de preenchimento obrigatório para concluir a avaliação.
*   A nota total atribuída por um avaliador (`SUM(notas_dos_criterios)`) nunca poderá ultrapassar `10.00`.

### RN03 — Trava de Distribuição e Auto-Atribuição Consciente (Autorização)
*   Um avaliador só pode visualizar e avaliar trabalhos pertencentes a simpósios aos quais esteja explicitamente vinculado na tabela `symposium_evaluator`. Se não estiver vinculado ao simpósio do trabalho, tanto `/avaliar/{uuid}` quanto a auto-atribuição são bloqueadas com HTTP `403`.
*   Além do vínculo com o simpósio, o avaliador só visualiza o formulário de notas e salva avaliações de trabalhos vinculados a ele na tabela de distribuição (`assignments`).
*   Caso um avaliador ativo (`role:evaluator`) vinculado ao simpósio escaneie ou acesse `/avaliar/{uuid}` de um trabalho que não lhe foi atribuído em um simpósio com status `active`, o sistema deve exibir um modal/alerta destacado de confirmação contendo o título do trabalho, o(s) nome(s) do(s) apresentador(es), a mensagem *"Você não foi atribuído para avaliar este trabalho. Tem certeza que deseja continuar?"*, o botão secundário **"Cancelar / Meus Trabalhos"** (retornando para `/avaliador/trabalhos`) e o botão primário **"OK, continuar"** bloqueado por um timer regressivo de 5 segundos.
*   Ao confirmar após o término do timer, o backend valida novamente que o avaliador está vinculado ao simpósio e que o simpósio está `active`, vincula o avaliador autenticado ao trabalho na tabela de distribuição (`assignments`) de forma idempotente gravando `is_self_assigned = true` (preservando `false` caso o vínculo já tenha sido distribuído pelo administrador) e redireciona para `/avaliar/{uuid}`, liberando o formulário de avaliação.
*   As telas administrativas exibem o indicador **Auto-atribuído** para vínculos e avaliações originados por auto-atribuição (`is_self_assigned = true`).
*   Em simpósios com status `draft` ou `closed` (ou quando o usuário não tem vínculo com o simpósio ou não possui perfil `evaluator`), o sistema mantém o bloqueio padrão HTTP `403` com página amigável e bloqueio de auto-atribuição no backend.

### RN04 — Unicidade e Janela de Edição da Avaliação
*   Cada avaliador pode possuir no máximo **uma** avaliação por trabalho (chave única composta por `work_id` e `evaluator_id`).
*   Enquanto o simpósio estiver com status `active`, o avaliador pode reabrir um trabalho já avaliado (via QR Code ou pela lista "Meus Trabalhos") para editar e salvar novamente suas notas.
*   Quando o simpósio estiver com status `closed`, o formulário de avaliação fica em modo **somente leitura**, impedindo novas avaliações ou edições.
*   Se o simpósio estiver com status `draft`, nenhum avaliador pode acessar o formulário de avaliação.

### RN05 — Fluxo de Autenticação via QR Code (`url.intended`)
*   Se o avaliador escanear o QR Code de um trabalho sem possuir sessão ativa no navegador do celular, o middleware `auth` do Laravel deve armazenar a URL `/avaliar/{uuid}` em `url.intended` e redirecionar para `/login`.
*   Imediatamente após o login bem-sucedido, o sistema deve redirecionar o avaliador automaticamente para `/avaliar/{uuid}` (e não para a tela inicial genérica).

### RN06 — Cálculo da Nota Final Consolidada
*   **Nota do Avaliador:** $\text{Nota}_{\text{avaliador}} = \sum_{i=1}^{n} \text{nota}_{\text{critério } i}$
*   **Nota Final do Trabalho:** Média aritmética simples das notas finais de todos os avaliadores que já concluíram a avaliação daquele trabalho (arredondada para 2 casas decimais).
*   Trabalhos que ainda não possuem nenhuma avaliação concluída devem aparecer no ranking com indicação de "Aguardando avaliação" (sem nota `0.00` artificial).

---

## 6. Requisitos Não Funcionais (RNF)

*   **RNF01 — Performance e Confiabilidade Mobile:** A página `/avaliar/{uuid}` deve ser leve, carregar rapidamente em redes 4G instáveis e não depender de scripts pesados.
*   **RNF02 — Transacionalidade:** O salvamento de uma avaliação (cabeçalho da avaliação + notas individuais de cada critério) deve ocorrer dentro de uma transação de banco de dados (`DB::transaction`), garantindo que nenhuma avaliação seja salva pela metade.
*   **RNF03 — Isolamento de Rotas e Policies:** Todas as rotas administrativas devem estar protegidas por middleware de verificação de papel (`role:admin`). Todas as ações de avaliação devem ser validadas via Laravel Policy (`EvaluationPolicy`).
*   **RNF04 — Precisão Numérica:** Todas as somas e validações de `10.00` devem evitar imprecisão de ponto flutuante (representar e calcular valores decimais com `Brick\Math\BigDecimal` via pacote `brick/math` no PHP e `DECIMAL(4,2)` no banco).
*   **RNF05 — Impressão Limpa:** A tela de impressão de QR Codes em lote deve ocultar menus, barras laterais e botões usando classes de impressão (`print:hidden`) e evitar quebra de página no meio de um cartão de QR Code (`break-inside-avoid`).

---

## 7. Especificação Completa de Casos de Uso

### UC01 — Gerenciar Simpósio e Configurar Critérios de Avaliação
*   **Ator Principal:** Administrador (`admin`)
*   **Pré-condições:** Usuário autenticado como `admin`.
*   **Pós-condições:** Simpósio criado/atualizado com critérios cuja soma de `max_score` é igual a `10.00`, apto a ser ativado.
*   **Fluxo Principal:**
    1. O Administrador acessa o menu "Simpósios" e clica em "Novo Simpósio".
    2. Preenche nome, edição, datas e descrição, e salva. O sistema cria o simpósio com status `draft`.
    3. Na página de detalhes do simpósio, o Administrador acessa a seção "Critérios de Avaliação".
    4. O sistema exibe uma barra/indicador de progresso mostrando a pontuação já distribuída (ex: `0,00 / 10,00 — Restam 10,00 pontos`).
    5. O Administrador adiciona um critério informando nome (ex: *Coerência*), descrição opcional e nota máxima (`max_score = 2.00`).
    6. O sistema valida que `max_score` está entre `0.01` e `10.00` e que a nova soma não ultrapassa `10.00`, salva o critério e atualiza o indicador (ex: `2,00 / 10,00 — Restam 8,00 pontos`).
    7. O Administrador repete os passos 5 e 6 até que a soma dos critérios atinja exatamente `10.00`.
    8. O sistema habilita a ação "Ativar Simpósio". O Administrador clica em ativar e o status muda para `active`.
*   **Fluxos Alternativos e Exceções:**
    *   **FA01 (Soma acima de 10,00):** No passo 6, se o valor informado fizer o somatório ultrapassar `10.00`, o sistema bloqueia o salvamento e exibe erro: *"A soma dos critérios não pode ultrapassar 10,00. Saldo disponível: X,XX."*
    *   **FA02 (Tentativa de ativar com soma menor que 10,00):** Se o Administrador tentar mudar o status para `active` com soma inferior a `10.00`, o sistema impede a ação e alerta que os critérios precisam somar exatamente `10,00`.
    *   **FA03 (Simpósio já possui avaliações):** Se o Administrador tentar alterar `max_score` ou excluir um critério de um simpósio que já tem notas lançadas, o sistema bloqueia a alteração e informa o motivo.

---

### UC02 — Cadastrar Trabalhos e Emitir QR Codes
*   **Ator Principal:** Administrador (`admin`)
*   **Pré-condições:** Usuário autenticado como `admin` e ao menos um simpósio cadastrado.
*   **Pós-condições:** Trabalho salvo com `uuid` único e QR Code disponível para visualização, download ou impressão.
*   **Fluxo Principal:**
    1. O Administrador acessa o simpósio desejado e vai para a aba "Trabalhos".
    2. Clica em "Novo Trabalho" e informa título, código (opcional), nome(s) do(s) apresentador(es) e informações complementares.
    3. O sistema salva o trabalho e gera automaticamente o campo `uuid`.
    4. Na listagem de trabalhos, o Administrador clica no botão "QR Code" de um trabalho específico para visualizar o código em tela (com opção de baixar imagem) ou clica em "Imprimir Todos os QR Codes".
    5. O sistema renderiza os cartões contendo: QR Code apontando para `/avaliar/{uuid}`, nome do simpósio, código, título do trabalho e nome do apresentador.
*   **Fluxos Alternativos e Exceções:**
    *   **FA01 (Edição de trabalho):** Editar título ou apresentador não altera o `uuid`, mantendo válidos quaisquer QR Codes já impressos.

---

### UC03 — Cadastrar Avaliadores, Vincular ao Simpósio e Distribuir Trabalhos
*   **Ator Principal:** Administrador (`admin`)
*   **Pré-condições:** Usuário autenticado como `admin`; simpósio e trabalhos cadastrados.
*   **Pós-condições:** Avaliadores cadastrados, vinculados aos simpósios em `symposium_evaluator` e atribuídos aos respectivos trabalhos.
*   **Fluxo Principal:**
    1. O Administrador acessa o menu "Avaliadores", cadastra os membros da banca (nome, e-mail, senha inicial) com perfil `evaluator`.
    2. Dentro do simpósio desejado, na aba **Avaliadores** (`/admin/simposios/{symposium}/avaliadores`), vincula ou remove avaliadores do simpósio. Avaliadores que já concluíram avaliações naquele simpósio têm a remoção bloqueada para preservar os dados lançados.
    3. Em seguida, acessa a aba **Distribuição** dentro do simpósio.
    4. Seleciona um avaliador (ou um trabalho) e marca na lista quais trabalhos serão avaliados por ele.
    5. O Administrador clica em "Salvar Distribuição".
    6. O sistema persiste os vínculos na tabela de atribuições e exibe o resumo atualizado de quantos trabalhos cada avaliador possui.
*   **Fluxos Alternativos e Exceções:**
    *   **FA01 (Desvincular trabalho já avaliado):** Se o Administrador tentar remover um vínculo entre avaliador e trabalho que já possui uma avaliação salva, o sistema impede a remoção direta (ou exige confirmação explícita alertando que a avaliação existente será afetada).

---

### UC04 — Avaliar Trabalho via QR Code (Fluxo Mobile)
*   **Ator Principal:** Avaliador (`evaluator`)
*   **Pré-condições:** Simpósio com status `active`, trabalho atribuído ao avaliador e QR Code disponível.
*   **Pós-condições:** Notas por critério e nota final do avaliador persistidas no banco de dados.
*   **Fluxo Principal:**
    1. O Avaliador aponta a câmera do celular para o QR Code do apresentador e abre a URL `/avaliar/{uuid}`.
    2. O sistema verifica que o usuário está autenticado, que o simpósio está `active` e que o trabalho está atribuído a esse avaliador.
    3. O sistema renderiza a tela mobile-first exibindo:
        *   Título do trabalho e nome do(s) apresentador(es).
        *   Um campo numérico para cada critério do simpósio, mostrando o nome, descrição (se houver) e o limite máximo (ex: `Coerência — 0 a 2,00`).
        *   Campo opcional de observações.
        *   Rodapé fixo ou destaque visual com a soma total em tempo real (`0,00 / 10,00`).
    4. O Avaliador preenche a nota de cada critério. A cada digitação, a soma total na tela é atualizada instantaneamente.
    5. O Avaliador toca em "Salvar Avaliação".
    6. O backend valida que todas as notas foram informadas e que cada nota está no intervalo `[0.00, criterion.max_score]`.
    7. O sistema salva a avaliação e as notas dos critérios dentro de uma transação de banco de dados.
    8. O sistema exibe mensagem de confirmação ("Avaliação registrada com sucesso! Nota: X,XX / 10,00") e um botão para ir para "Meus Trabalhos".
*   **Fluxos Alternativos e Exceções:**
    *   **FA01 (Avaliador não autenticado):** No passo 2, se não houver sessão ativa, o sistema redireciona para `/login` salvando `/avaliar/{uuid}` em `url.intended`. Após o login, retorna automaticamente ao passo 2.
    *   **FA02 (Trabalho não atribuído ao avaliador):** No passo 2, se não existir vínculo de distribuição para o avaliador autenticado:
        *   **Simpósio `active`:** O sistema exibe um modal/alerta destacado com o título do trabalho, o(s) nome(s) do(s) apresentador(es) e a mensagem *"Você não foi atribuído para avaliar este trabalho. Tem certeza que deseja continuar?"*, oferecendo o botão **"Cancelar / Meus Trabalhos"** e o botão **"OK, continuar"** (habilitado após contagem regressiva de 5 segundos). Ao confirmar, o backend valida que o simpósio continua `active`, cria o vínculo de atribuição de forma idempotente com `is_self_assigned = true` e redireciona para `/avaliar/{uuid}`, seguindo para o passo 3.
        *   **Simpósio `draft` ou `closed`:** O sistema bloqueia a auto-atribuição e retorna HTTP `403` com tela amigável: *"Este trabalho não está na sua lista de avaliação."* e botão para "Meus Trabalhos".
    *   **FA03 (Nota acima do máximo do critério):** No passo 6, se o avaliador digitar `2.5` em um critério cujo `max_score` é `2.0`, o sistema bloqueia o salvamento e destaca o campo com erro de validação.
    *   **FA04 (Reavaliação / Edição):** Se o avaliador acessar novamente `/avaliar/{uuid}` de um trabalho já avaliado enquanto o simpósio estiver `active`, o formulário carrega preenchido com as notas anteriores permitindo atualização.
    *   **FA05 (Simpósio encerrado):** Se o simpósio estiver `closed`, o sistema exibe as notas lançadas em modo somente leitura, sem botão de salvar.
    *   **FA07 (Trabalho declarado como ausente):** Enquanto o simpósio e o trabalho estiverem `active`, o avaliador vinculado ao simpósio pode acionar **"Apresentador Ausente"** com confirmação em modal. Trabalhos com `status = absent` exibem aviso explícito e bloqueiam o lançamento ou edição de notas no formulário e no backend (podendo ser reativados apenas pelo Administrador em simpósio não encerrado).

---

### UC05 — Consultar Lista Pessoal de Trabalhos em Abas (Fallback do QR Code)
*   **Ator Principal:** Avaliador (`evaluator`)
*   **Pré-condições:** Usuário autenticado como `evaluator`.
*   **Fluxo Principal:**
    1. O Avaliador acessa a rota inicial `/avaliador/trabalhos` (ou clica em "Meus Trabalhos").
    2. O sistema considera exclusivamente os simpósios com status `active` aos quais o avaliador está vinculado em `symposium_evaluator` (exibindo estado vazio amigável caso não haja vínculo).
    3. Os trabalhos desses simpósios vinculados são apresentados em **2 abas (Tabs) com contadores**:
        *   **Atribuídos a mim (padrão):** lista os trabalhos atribuídos ao avaliador agrupados por simpósio, com badge de status (`Pendente` ou `Avaliado — Nota X,XX`).
        *   **Não atribuídos:** lista os demais trabalhos dos simpósios vinculados ainda não atribuídos a ele.
    4. O Avaliador toca em qualquer trabalho da aba **Atribuídos a mim** para abrir o formulário em `/avaliar/{uuid}`, ou toca em um trabalho da aba **Não atribuídos** para acessar `/avaliar/{uuid}` e passar pelo fluxo de confirmação com timer regressivo e auto-atribuição (**UC04 — FA02**).

---

### UC06 — Acompanhar Progresso e Consultar Ranking Final
*   **Ator Principal:** Administrador (`admin`)
*   **Pré-condições:** Usuário autenticado como `admin` e simpósio cadastrado.
*   **Fluxo Principal:**
    1. O Administrador acessa o painel do simpósio.
    2. O sistema exibe cards de resumo: total de trabalhos, total de alocações, avaliações concluídas, avaliações pendentes e percentual de conclusão.
    3. O Administrador acessa a aba "Resultados / Ranking".
    4. O sistema exibe o **Ranking de Trabalhos** agrupado por modalidade (`type_presentation`) em seções distintas — com registros `null`/vazios reunidos ao final em **"Sem modalidade informada"** —, ordenando os trabalhos de forma decrescente pela média final consolidada e reiniciando a numeração de posição (`1º`, `2º`, `3º`...) em cada modalidade (com posição, título, apresentador, quantidade de avaliações recebidas vs. esperadas e média final, ou *"Aguardando avaliação"*). Trabalhos `absent` permanecem excluídos do ranking.
    5. Ao clicar em um trabalho, o Administrador visualiza o detalhamento das notas atribuídas por cada avaliador em cada critério, bem como eventuais observações.
    6. Ao final do evento, o Administrador altera o status do simpósio para `closed` (Encerrado), travando todas as avaliações para edição.

---

## 8. Mapa de Rotas Sugerido (Referência para Implementação)

| Método | Rota | Middleware / Papel | Finalidade |
| :--- | :--- | :--- | :--- |
| `GET/POST` | `/login` | `guest` | Autenticação (suporte a `redirect()->intended()`) |
| `GET` | `/avaliar/{work:uuid}` | `auth`, `role:evaluator` | Formulário mobile de avaliação via QR Code |
| `POST` | `/avaliar/{work:uuid}/auto-atribuir` | `auth`, `active`, `role:evaluator` | Confirmação de auto-atribuição consciente em simpósio ativo |
| `POST` | `/avaliar/{work:uuid}/ausente` | `auth`, `active`, `role:evaluator` | Declaração de ausência do apresentador por avaliador vinculado |
| `POST` | `/avaliar/{work:uuid}` | `auth`, `role:evaluator` | Persistência/atualização da avaliação |
| `GET` | `/avaliador/trabalhos` | `auth`, `role:evaluator` | Lista pessoal de trabalhos atribuídos |
| `GET` | `/admin/dashboard` | `auth`, `role:admin` | Visão geral dos simpósios |
| `RESOURCE` | `/admin/simposios` | `auth`, `role:admin` | CRUD de simpósios + ação de alterar status |
| `RESOURCE` | `/admin/simposios/{symposium}/criterios` | `auth`, `role:admin` | CRUD de critérios com trava de soma `<= 10.00` |
| `RESOURCE` | `/admin/simposios/{symposium}/trabalhos` | `auth`, `role:admin` | CRUD de trabalhos e visualização de QR Code |
| `PATCH` | `/admin/simposios/{symposium}/trabalhos/{work}/ausente` | `auth`, `role:admin` | Declara trabalho como ausente |
| `PATCH` | `/admin/simposios/{symposium}/trabalhos/{work}/reativar` | `auth`, `role:admin` | Reativa trabalho marcado como ausente |
| `GET` | `/admin/simposios/{symposium}/qrcodes/imprimir` | `auth`, `role:admin` | Página de impressão em lote de QR Codes |
| `GET` | `/admin/simposios/{symposium}/avaliadores` | `auth`, `role:admin` | Gerenciamento de avaliadores vinculados ao simpósio |
| `GET/POST` | `/admin/simposios/{symposium}/distribuicao` | `auth`, `role:admin` | Matriz/formulário de alocação de avaliadores |
| `GET` | `/admin/simposios/{symposium}/ranking` | `auth`, `role:admin` | Progresso das avaliações e ranking consolidado |
| `RESOURCE` | `/admin/avaliadores` | `auth`, `role:admin` | CRUD de usuários avaliadores |