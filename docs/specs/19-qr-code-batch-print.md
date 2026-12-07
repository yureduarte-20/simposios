# 19 — Impressão em Lote de QR Codes

## Objetivo
Oferecer uma página otimizada para impressão com os QR Codes de todos os trabalhos de um simpósio, em cartões que não quebram entre páginas (**RF06**, **RNF05**, **UC02** passo 5).

## Dependências
- 18 — QR Code Individual

## Escopo Técnico

### Rota
| Método | URI | Nome | Controller |
| :--- | :--- | :--- | :--- |
| GET | `/admin/simposios/{symposium}/qrcodes/imprimir` | `admin.symposia.qrcodes.print` | `Admin\QrCodePrintController@show` |

### Arquivos a criar/modificar
- `app/Http/Controllers/Admin/QrCodePrintController.php` — carrega trabalhos ordenados por `code`, `title` com `mainPresenter`; gera SVGs via `WorkQrCodeGenerator`.
- `resources/views/admin/qrcodes/print.blade.php` — layout próprio (sem sidebar), barra superior `print:hidden` com "Imprimir" (`window.print()`) e "Voltar".
- Cartão por trabalho: QR Code, nome do simpósio, código, título e apresentador principal; classes `break-inside-avoid`; grade 2 colunas em A4 (`@page { size: A4; margin: 12mm; }`).
- `resources/views/admin/works/index.blade.php` — ação "Imprimir todos os QR Codes".
- `tests/Feature/Admin/QrCodePrintTest.php`

### Regras
- Menus, sidebar e botões ocultos na impressão (`print:hidden`).
- Simpósio sem trabalhos exibe `x-empty-state` com link para cadastrar trabalho.

## Fora de Escopo
- Geração de PDF no servidor.
- Personalização de layout/tamanho do cartão pelo usuário.

## Critérios de Aceite
- [x] Página lista um cartão por trabalho do simpósio (e nenhum de outro simpósio).
- [x] Cada cartão contém código, título, apresentador principal e o SVG do QR Code.
- [x] HTML contém `break-inside-avoid` nos cartões e `print:hidden` na barra de ações.
- [x] Rota inacessível para avaliadores.
- [x] Testes, Pint e `changlog.md` atualizados.
