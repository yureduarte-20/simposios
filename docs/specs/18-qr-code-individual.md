# 18 — Geração de QR Code Individual por Trabalho

## Objetivo
Gerar localmente (sem APIs externas) o QR Code de cada trabalho apontando para a URL absoluta `/avaliar/{uuid}`, com visualização em tela e download (**RF06**, **UC02** passos 4–5).

## Dependências
- 13 — Administração de Trabalhos
- 17 — Formulário de Avaliação (rota nomeada `evaluation.show`)

## Escopo Técnico

### Dependência Composer
- `chillerlan/php-qrcode` (gera SVG puro em PHP, sem exigir Imagick). Instalar via `docker exec simposio-ufopa-app composer require chillerlan/php-qrcode`.

### Rotas
| Método | URI | Nome | Controller |
| :--- | :--- | :--- | :--- |
| GET | `/admin/simposios/{symposium}/trabalhos/{work}/qrcode` | `admin.symposia.works.qrcode` | `Admin\WorkQrCodeController@show` |
| GET | `/admin/simposios/{symposium}/trabalhos/{work}/qrcode.svg` | `admin.symposia.works.qrcode.download` | `Admin\WorkQrCodeController@download` |

### Arquivos a criar/modificar
- `app/Services/QrCode/WorkQrCodeGenerator.php`
  - `url(Work $work): string` → `route('evaluation.show', $work, absolute: true)`.
  - `svg(Work $work): string` → SVG com correção de erro nível **M** e margem adequada para impressão.
- `app/Http/Controllers/Admin/WorkQrCodeController.php`
  - `show`: view com QR em destaque, URL legível, código/título/apresentador e botão "Baixar SVG".
  - `download`: `Content-Type: image/svg+xml`, `Content-Disposition: attachment; filename="qrcode-{code|id}.svg"`.
- `resources/views/admin/works/qrcode.blade.php`
- `app/Livewire/Admin/Works/WorkTable.php` — ação "QR Code" por linha.
- `tests/Feature/Admin/WorkQrCodeTest.php`, `tests/Unit/Services/WorkQrCodeGeneratorTest.php`

### Regras
- A URL usa exclusivamente o `uuid` (nunca o `id`).
- `APP_URL` deve estar correto no ambiente do evento para gerar URLs absolutas válidas (documentar em `AGENTS.md`/README).

## Fora de Escopo
- Página de impressão em lote (spec 19).
- Formato PNG (o RF06 aceita SVG **ou** PNG; SVG atende sem dependências nativas).

## Critérios de Aceite
- [ ] `WorkQrCodeGenerator::url()` retorna `{APP_URL}/avaliar/{uuid}`.
- [ ] Download retorna SVG válido com os headers especificados.
- [ ] Editar o trabalho não altera a URL codificada.
- [ ] Rotas inacessíveis para avaliadores; trabalho de outro simpósio → `404`.
- [ ] Nenhuma chamada HTTP externa na geração (verificado com `Http::preventStrayRequests()`).
- [ ] Testes, Pint e `changlog.md` atualizados.
