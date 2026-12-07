<?php

namespace Tests\Feature\Components;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Js;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class UiKitTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        View::share('errors', new ViewErrorBag);
    }

    public function test_input_renders_mobile_friendly_attributes_and_error_state(): void
    {
        $cleanHtml = Blade::render('<x-input name="title" id="campo-titulo" label="Título" required />');

        $this->assertStringContainsString('for="campo-titulo"', $cleanHtml);
        $this->assertStringContainsString('id="campo-titulo"', $cleanHtml);
        $this->assertStringContainsString('text-base', $cleanHtml);
        $this->assertStringContainsString('min-h-11', $cleanHtml);
        $this->assertStringNotContainsString('dark:', $cleanHtml);

        $errorBag = (new ViewErrorBag)->put('default', new MessageBag([
            'title' => ['Informe o título do trabalho.'],
        ]));
        View::share('errors', $errorBag);

        $errorHtml = Blade::render('<x-input name="title" id="campo-titulo" label="Título" />');

        $this->assertStringContainsString('border-danger', $errorHtml);
        $this->assertStringContainsString('aria-invalid="true"', $errorHtml);
        $this->assertStringContainsString('role="alert"', $errorHtml);
        $this->assertStringContainsString('Informe o título do trabalho.', $errorHtml);
    }

    public function test_select_and_native_select_render_correctly_and_show_errors(): void
    {
        $errorBag = (new ViewErrorBag)->put('default', new MessageBag([
            'symposium_id' => ['Selecione um simpósio.'],
        ]));
        View::share('errors', $errorBag);

        $nativeHtml = Blade::render('
            <x-select.native name="symposium_id" label="Simpósio">
                <option value="1">Simpósio 2026</option>
            </x-select.native>
        ');

        $this->assertStringContainsString('border-danger', $nativeHtml);
        $this->assertStringContainsString('role="alert"', $nativeHtml);
        $this->assertStringContainsString('Selecione um simpósio.', $nativeHtml);
        $this->assertStringNotContainsString('dark:', $nativeHtml);

        $prelineSelectHtml = Blade::render('
            <x-select name="symposium_id" label="Simpósio">
                <option value="1">Simpósio 2026</option>
            </x-select>
        ');

        $this->assertStringContainsString('Selecione uma op', $prelineSelectHtml);
        $this->assertStringContainsString('Buscar...', $prelineSelectHtml);
        $this->assertStringContainsString('Selecione um simpósio.', $prelineSelectHtml);
        $this->assertStringNotContainsString('dark:', $prelineSelectHtml);

        preg_match("/data-hs-select='([^']+)'/", $prelineSelectHtml, $matches);
        $this->assertNotEmpty($matches[1] ?? null);
        $decodedSelectConfig = json_decode($matches[1], true);
        $this->assertSame('Selecione uma opção', $decodedSelectConfig['placeholder']);
    }

    public function test_buttons_and_outline_buttons_render_without_legacy_dark_classes(): void
    {
        $solidHtml = Blade::render('<x-button color="primary">Salvar</x-button>');
        $outlineHtml = Blade::render('<x-button.outline color="danger">Remover</x-button.outline>');

        $this->assertStringContainsString('bg-primary', $solidHtml);
        $this->assertStringContainsString('min-h-11', $solidHtml);
        $this->assertStringContainsString('Salvar', $solidHtml);
        $this->assertStringNotContainsString('dark:', $solidHtml);

        $this->assertStringContainsString('border-danger', $outlineHtml);
        $this->assertStringContainsString('text-danger', $outlineHtml);
        $this->assertStringContainsString('Remover', $outlineHtml);
        $this->assertStringNotContainsString('dark:', $outlineHtml);
    }

    public function test_badge_renders_all_five_variants(): void
    {
        $variants = [
            'neutral' => 'border-line',
            'brand' => 'bg-brand-50',
            'accent' => 'bg-accent-50',
            'success' => 'bg-success-soft',
            'danger' => 'bg-danger-soft',
        ];

        foreach ($variants as $variant => $expectedClass) {
            $html = Blade::render('<x-badge :variant="$variant">Status</x-badge>', ['variant' => $variant]);

            $this->assertStringContainsString($expectedClass, $html);
            $this->assertStringContainsString('Status', $html);
            $this->assertStringNotContainsString('dark:', $html);
        }
    }

    public function test_page_header_renders_title_description_and_actions(): void
    {
        $html = Blade::render('
            <x-page-header title="Simpósios" description="Gerencie os eventos cadastrados.">
                <x-slot:actions>
                    <x-button>Novo simpósio</x-button>
                </x-slot:actions>
            </x-page-header>
        ');

        $this->assertStringContainsString('font-display', $html);
        $this->assertStringContainsString('Simpósios', $html);
        $this->assertStringContainsString('Gerencie os eventos cadastrados.', $html);
        $this->assertStringContainsString('Novo simpósio', $html);
    }

    public function test_empty_state_renders_title_description_and_action(): void
    {
        $html = Blade::render('
            <x-empty-state title="Nenhum simpósio cadastrado" description="Crie o primeiro evento para começar.">
                <x-button>Cadastrar simpósio</x-button>
            </x-empty-state>
        ');

        $this->assertStringContainsString('Nenhum simpósio cadastrado', $html);
        $this->assertStringContainsString('Crie o primeiro evento para começar.', $html);
        $this->assertStringContainsString('Cadastrar simpósio', $html);
    }

    public function test_alert_switch_errors_and_confirm_dialog_render_in_portuguese_without_dark_classes(): void
    {
        $errorBag = (new ViewErrorBag)->put('default', new MessageBag([
            'email' => ['E-mail inválido.'],
        ]));
        View::share('errors', $errorBag);

        $alertHtml = Blade::render('<x-alert type="warning">Atenção aos prazos.</x-alert>');
        $switchHtml = Blade::render('<x-switch label="Avaliador ativo" />');
        $errorsHtml = Blade::render('<x-errors />');
        $confirmHtml = Blade::render('<x-confirm-dialog />');

        foreach ([$alertHtml, $switchHtml, $errorsHtml, $confirmHtml] as $html) {
            $this->assertStringNotContainsString('dark:', $html);
        }

        $this->assertStringContainsString('role="alert"', $alertHtml);
        $this->assertStringContainsString('aria-label="Fechar"', $alertHtml);
        $this->assertStringContainsString('Avaliador ativo', $switchHtml);
        $this->assertStringContainsString('Verifique os dados informados.', $errorsHtml);
        $this->assertStringContainsString('E-mail inválido.', $errorsHtml);
        $this->assertStringContainsString('Cancelar', $confirmHtml);
        $this->assertStringContainsString('Confirmar', $confirmHtml);
        $this->assertStringContainsString('accept-modal', $confirmHtml);
    }

    public function test_flash_renders_toast_and_dispatches_session_messages(): void
    {
        session()->flash('success', 'Simpósio salvo.');
        session()->flash('error', 'Falha ao salvar.');

        $html = Blade::render('<x-flash />');

        $this->assertStringContainsString('x-data="toast(', $html);
        $this->assertStringContainsString('show-toast', $html);
        $this->assertStringContainsString(
            (string) Js::from(['type' => 'success', 'message' => 'Simpósio salvo.']),
            $html,
        );
        $this->assertStringContainsString(
            (string) Js::from(['type' => 'error', 'message' => 'Falha ao salvar.']),
            $html,
        );
        $this->assertStringContainsString('Fechar', $html);
        $this->assertStringNotContainsString('dark:', $html);
    }
}
