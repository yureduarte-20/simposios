<?php

namespace Tests\Feature\Admin;

use App\Actions\Users\CreateEvaluator;
use App\Livewire\Admin\Evaluators\EvaluatorForm;
use App\Livewire\Admin\Evaluators\EvaluatorTable;
use App\Models\Assignment;
use App\Models\User;
use App\Models\Work;
use App\Notifications\EvaluatorAddedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class EvaluatorManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'evaluator', 'guard_name' => 'web']);
    }

    public function test_creates_evaluator_normalizing_email_and_does_not_allow_admin_as_evaluator(): void
    {
        $evaluator = app(CreateEvaluator::class)->handle(['name' => 'Avaliador Teste', 'email' => 'TESTE@SIMPOSIO.LOCAL', 'password' => 'segredo123']);
        $this->assertSame('teste@simposio.local', $evaluator->email);
        $this->assertTrue($evaluator->hasRole('evaluator'));

        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin)->get(route('admin.evaluators.edit', $admin->id))->assertNotFound();
    }

    public function test_password_is_optional_on_edit_and_deactivation_preserves_assignments(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $evaluator = User::factory()->evaluator()->create();
        $work = Work::factory()->create();
        Assignment::factory()->create(['work_id' => $work->id, 'evaluator_id' => $evaluator->id]);

        Livewire::actingAs($admin)->test(EvaluatorForm::class, ['evaluator' => $evaluator])
            ->set('name', 'Avaliador Alterado')
            ->set('email', $evaluator->email)
            ->set('password', '')
            ->set('password_confirmation', '')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::actingAs($admin)->test(EvaluatorTable::class)->call('toggleActive', $evaluator->id);
        $this->assertFalse($evaluator->fresh()->is_active);
        $this->assertDatabaseHas('assignments', ['evaluator_id' => $evaluator->id]);
    }

    public function test_email_uniqueness_is_case_insensitive(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        User::factory()->evaluator()->create(['email' => 'existente@simposio.local']);

        Livewire::actingAs($admin)->test(EvaluatorForm::class)
            ->set('name', 'Novo Avaliador')
            ->set('email', 'EXISTENTE@SIMPOSIO.LOCAL')
            ->set('password', 'segredo123')
            ->set('password_confirmation', 'segredo123')
            ->call('save')
            ->assertHasErrors(['email']);
    }

    public function test_sends_notification_with_email_and_password_when_evaluator_is_created(): void
    {
        Notification::fake();

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        Livewire::actingAs($admin)->test(EvaluatorForm::class)
            ->set('name', 'Avaliadora Notificada')
            ->set('email', 'AVALIADORA@SIMPOSIO.LOCAL')
            ->set('password', 'SenhaForte123')
            ->set('password_confirmation', 'SenhaForte123')
            ->call('save')
            ->assertHasNoErrors();

        $evaluator = User::query()->where('email', 'avaliadora@simposio.local')->firstOrFail();

        Notification::assertSentTo(
            $evaluator,
            EvaluatorAddedNotification::class,
            function (EvaluatorAddedNotification $notification, array $channels) use ($evaluator): bool {
                $mail = $notification->toMail($evaluator);
                $lines = implode("\n", $mail->introLines);

                return in_array('mail', $channels, true)
                    && $notification->plainPassword === 'SenhaForte123'
                    && str_contains($lines, 'avaliadora@simposio.local')
                    && str_contains($lines, 'SenhaForte123')
                    && str_contains($lines, 'Lembrar de mim')
                    && $mail->actionUrl === route('login');
            }
        );
    }

    public function test_does_not_send_added_notification_when_editing_evaluator(): void
    {
        Notification::fake();

        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $evaluator = User::factory()->evaluator()->create();

        Livewire::actingAs($admin)->test(EvaluatorForm::class, ['evaluator' => $evaluator])
            ->set('name', 'Nome Atualizado')
            ->set('email', $evaluator->email)
            ->set('password', 'NovaSenha123')
            ->set('password_confirmation', 'NovaSenha123')
            ->call('save')
            ->assertHasNoErrors();

        Notification::assertNothingSent();
    }

    public function test_generates_random_password_and_fills_both_password_inputs(): void
    {
        Notification::fake();

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $component = Livewire::actingAs($admin)->test(EvaluatorForm::class)
            ->set('name', 'Avaliador Aleatório')
            ->set('email', 'aleatorio@simposio.local')
            ->call('generatePassword');

        $generated = $component->get('password');

        $this->assertGreaterThanOrEqual(8, strlen($generated));
        $component->assertSet('password_confirmation', $generated)
            ->assertSet('showPassword', true)
            ->call('save')
            ->assertHasNoErrors();

        $evaluator = User::query()->where('email', 'aleatorio@simposio.local')->firstOrFail();

        Notification::assertSentTo(
            $evaluator,
            EvaluatorAddedNotification::class,
            fn (EvaluatorAddedNotification $notification): bool => $notification->plainPassword === $generated
        );
    }
}
