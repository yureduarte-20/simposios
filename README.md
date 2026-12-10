# Sistema de Avaliação de Trabalhos Acadêmicos em Simpósios

Aplicação web desenvolvida em Laravel para digitalizar e padronizar a avaliação presencial de trabalhos acadêmicos (pôsteres, banners e apresentações orais) em eventos científicos. Avaliadores escaneiam o **QR Code** do trabalho pelo celular e lançam as notas dos critérios diretamente em uma interface mobile-first, com consolidação automática de médias e ranking.

---

## Funcionalidades Principais

### Painel Administrativo (`admin`)
- **Simpósios e Ciclo de Vida:** cadastro, edição e controle de status (`Rascunho` → `Ativo` → `Encerrado`).
- **Critérios com Teto de 10,00 Pontos:** definição de critérios com `max_score` individual, saldo em tempo real, trava de ativação exigindo soma exata de `10,00` e bloqueio estrutural após ativação/avaliações.
- **Trabalhos, Áreas Temáticas e Apresentadores:** catálogo de áreas temáticas por simpósio, múltiplos apresentadores por trabalho (com principal definido) e `uuid` imutável para os QR Codes.
- **Avaliadores e Distribuição:** gestão de contas `evaluator` (com ativação/desativação preservando histórico), distribuição N:N por avaliador ou por trabalho (protegendo vínculos já avaliados) e sinalização de avaliadores **Auto-atribuídos** (`is_self_assigned`) nos trabalhos, ranking e relatório de notas.
- **Emissão de QR Codes:** visualização/download individual em SVG e página A4 para impressão em lote.
- **Acompanhamento, Ranking e Relatório:** progresso das avaliações, ranking consolidado com detalhamento por avaliador e relatório imprimível de notas.

### Área do Avaliador (`evaluator`)
- **Avaliação via QR Code (`/avaliar/{uuid}`):** formulário mobile-first com redirecionamento automático pós-login (`url.intended`), auto-atribuição consciente com confirmação de 5 segundos para trabalhos não atribuídos em simpósios ativos, cálculo da nota total em tempo real, edição enquanto o simpósio estiver ativo e modo somente leitura após encerramento.
- **Meus Trabalhos (`/avaliador/trabalhos`):** lista pessoal de trabalhos atribuídos com busca e indicação de status (`Pendente` ou `Avaliado`) como alternativa caso a câmera falhe.

---

## Stack e Arquitetura

- **Backend:** PHP 8.4, Laravel 12, PostgreSQL, `spatie/laravel-permission` (papéis `admin` e `evaluator`), `brick/math` (`Brick\Math\BigDecimal` + `DECIMAL(4,2)` sem `float`) e `simplesoftwareio/simple-qrcode` (SVG local).
- **Frontend:** Blade, Livewire 4, Alpine.js, Tailwind CSS v4 e Preline UI v5.1.
- **Arquitetura em Camadas:** `Rota -> Controller -> View Blade -> Componente Livewire` (sem componentes Livewire full-page nas rotas).

---

## Modelo de Dados (DER)

![DER - Sistema de Avaliação de Trabalhos Acadêmicos em Simpósios](docs/der_simposios.png)

Fonte editável em PlantUML: [`docs/der_simposios.puml`](docs/der_simposios.puml).

---

## Ambiente Local

O projeto executa PHP 8.4 e Node.js dentro do container Docker `simposio-ufopa-app`. Com os containers em execução:

```bash
# Executar migrations e seeders (em APP_ENV=local cria dados demonstrativos)
docker exec simposio-ufopa-app php artisan migrate --seed

# Compilar assets frontend (Vite + Tailwind v4 + Preline)
docker exec simposio-ufopa-app npm run build
```

### Criar usuário manualmente via CLI

```bash
docker exec -it simposio-ufopa-app php artisan app:create-user
```

### Dados e Credenciais de Demonstração (`APP_ENV=local`)

Em ambiente `local`, o seeder (`DemoSymposiumSeeder`) cria contas de teste e três simpósios de exemplo (`Ativo`, `Rascunho` e `Encerrado`). É seguro rodar `php artisan db:seed` novamente para restaurar/atualizar o cenário sem duplicar registros.

| Perfil | E-mail | Senha |
| :--- | :--- | :--- |
| Administrador | `admin@simposio.local` | `password` |
| Avaliador inicial | `avaliador@simposio.local` | `password` |
| Avaliadores de demonstração (ativos) | `avaliador.demo01@simposio.local` a `avaliador.demo04@simposio.local` | `password` |
| Avaliador de demonstração (inativo) | `avaliador.demo05@simposio.local` | `password` |

> **Atenção:** nunca utilize essas credenciais em produção. O seeder demonstrativo é ignorado fora de `APP_ENV=local`.

---

## QR Codes em Rede Local e Produção

Os QR Codes codificam a URL absoluta `/avaliar/{uuid}` a partir da variável `APP_URL`:

1. Configure `APP_URL` no `.env` com o endereço HTTPS acessível pelos celulares dos avaliadores (ex.: `https://simposio.exemplo.edu.br` ou o host/IP HTTPS da rede do evento).
2. **Não use `localhost`** ao gerar cartões para leitura em outros dispositivos (`localhost` aponta para o próprio celular).
3. Gere ou imprima os QR Codes somente após confirmar o `APP_URL` definitivo.

---

## Testes e Qualidade

```bash
# Suíte completa de testes (PHPUnit)
docker exec simposio-ufopa-app php artisan test

# Verificação de estilo de código PHP (Laravel Pint)
docker exec simposio-ufopa-app ./vendor/bin/pint --test

# Build de produção dos assets
docker exec simposio-ufopa-app npm run build
```

---

## Documentação do Projeto

- [`AGENTS.md`](AGENTS.md) — guia de engenharia, regras arquiteturais e convenções do projeto.
- [`docs/01-visao-e-casos-de-uso.md`](docs/01-visao-e-casos-de-uso.md) — documento de visão, requisitos (RF/RN/RNF) e casos de uso (UC01–UC06).
- [`docs/specs/00-index.md`](docs/specs/00-index.md) — índice das especificações técnicas do MVP.
- [`docs/der_simposios.puml`](docs/der_simposios.puml) — diagrama entidade-relacionamento (PlantUML).
- [`changlog.md`](changlog.md) — histórico cronológico de alterações do projeto.
