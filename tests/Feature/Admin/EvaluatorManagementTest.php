<?php

namespace Tests\Feature\Admin;

use App\Actions\Users\CreateEvaluator;
use App\Livewire\Admin\Evaluators\EvaluatorForm;
use App\Livewire\Admin\Evaluators\EvaluatorTable;
use App\Models\Assignment;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
