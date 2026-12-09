<?php

namespace Tests\Feature\Admin;

use App\Models\Assignment;
use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\EvaluationScore;
use App\Models\Presenter;
use App\Models\Symposium;
use App\Models\User;
use App\Models\Work;
use App\Services\Results\SymposiumResultsExport;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Rap2hpoutre\FastExcel\FastExcel;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class RankingExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'evaluator', 'guard_name' => 'web']);
    }

    public function test_admin_can_export_xlsx_with_works_and_evaluations_sheets(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $symposium = Symposium::factory()->active()->create([
            'name' => 'SICABAM',
            'edition' => 'I',
        ]);

        $criterionOne = Criterion::factory()->for($symposium)->create([
            'name' => 'Metodologia',
            'max_score' => '5.00',
            'display_order' => 1,
        ]);
        $criterionTwo = Criterion::factory()->for($symposium)->create([
            'name' => 'Apresentação',
            'max_score' => '3.00',
            'display_order' => 2,
        ]);
        $criterionThree = Criterion::factory()->for($symposium)->create([
            'name' => 'Nota Final',
            'max_score' => '2.00',
            'display_order' => 3,
        ]);

        $evaluatedWork = Work::factory()->for($symposium)->create([
            'code' => 'TRB-001',
            'title' => 'Manejo Agroecológico',
        ]);
        $evaluatedWork->presenters()->delete();
        Presenter::factory()->for($evaluatedWork)->create(['name' => 'Maria Coautora', 'is_main' => false]);
        Presenter::factory()->main()->for($evaluatedWork)->create(['name' => 'Ana Principal']);

        $pendingWork = Work::factory()->for($symposium)->create([
            'code' => null,
            'title' => 'Trabalho Sem Avaliações',
        ]);
        $pendingWork->presenters()->delete();

        $otherSymposium = Symposium::factory()->active()->create(['name' => 'Outro Simpósio']);
        $otherCriterion = Criterion::factory()->for($otherSymposium)->create(['name' => 'Critério Externo', 'max_score' => '10.00']);
        $otherWork = Work::factory()->for($otherSymposium)->create(['title' => 'Trabalho Externo']);
        $otherEvaluator = User::factory()->evaluator()->create(['name' => 'Avaliador Externo']);
        $otherAssignment = Assignment::factory()->create(['work_id' => $otherWork->id, 'evaluator_id' => $otherEvaluator->id]);
        $otherEvaluation = Evaluation::factory()->for($otherAssignment)->create(['total_score' => '9.00']);
        EvaluationScore::factory()->create(['evaluation_id' => $otherEvaluation->id, 'criterion_id' => $otherCriterion->id, 'score' => '9.00']);

        $evaluatorOne = User::factory()->evaluator()->create(['name' => 'Avaliadora Um']);
        $evaluatorTwo = User::factory()->evaluator()->create(['name' => 'Avaliador Dois']);

        $assignmentOne = Assignment::factory()->create(['work_id' => $evaluatedWork->id, 'evaluator_id' => $evaluatorOne->id]);
        $assignmentTwo = Assignment::factory()->create(['work_id' => $evaluatedWork->id, 'evaluator_id' => $evaluatorTwo->id]);
        Assignment::factory()->create(['work_id' => $pendingWork->id, 'evaluator_id' => $evaluatorOne->id]);

        $evaluationOne = Evaluation::factory()->for($assignmentOne)->create([
            'total_score' => '7.00',
            'comments' => 'Metodologia consistente.',
        ]);
        EvaluationScore::factory()->create(['evaluation_id' => $evaluationOne->id, 'criterion_id' => $criterionOne->id, 'score' => '3.50']);
        EvaluationScore::factory()->create(['evaluation_id' => $evaluationOne->id, 'criterion_id' => $criterionTwo->id, 'score' => '2.00']);
        EvaluationScore::factory()->create(['evaluation_id' => $evaluationOne->id, 'criterion_id' => $criterionThree->id, 'score' => '1.50']);

        $evaluationTwo = Evaluation::factory()->for($assignmentTwo)->create([
            'total_score' => '8.00',
            'comments' => null,
        ]);
        EvaluationScore::factory()->create(['evaluation_id' => $evaluationTwo->id, 'criterion_id' => $criterionOne->id, 'score' => '4.50']);
        EvaluationScore::factory()->create(['evaluation_id' => $evaluationTwo->id, 'criterion_id' => $criterionTwo->id, 'score' => '2.50']);
        // Critério 3 propositalmente sem registro para testar caso de borda

        $response = $this->actingAs($admin)->get(route('admin.symposia.ranking.export', $symposium));

        $response->assertOk();
        $response->assertDownload('resultados-sicabam-i.xlsx');
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $response->headers->get('content-type'),
        );

        /** @var BinaryFileResponse $baseResponse */
        $baseResponse = $response->baseResponse;
        $filePath = $baseResponse->getFile()->getPathname();

        try {
            $sheets = (new FastExcel)->withSheetsNames()->importSheets($filePath);
        } finally {
            @unlink($filePath);
        }

        $this->assertSame(['Trabalhos', 'Avaliações'], $sheets->keys()->all());

        $worksRows = array_values($sheets['Trabalhos']);
        $this->assertCount(2, $worksRows);
        $this->assertSame([
            'Código' => 'TRB-001',
            'Nome do Trabalho' => 'Manejo Agroecológico',
            'Autores' => 'Ana Principal, Maria Coautora',
            'Quantidade de Avaliações' => 2,
            'Nota Final' => '7,50',
        ], $worksRows[0]);
        $this->assertSame([
            'Código' => '',
            'Nome do Trabalho' => 'Trabalho Sem Avaliações',
            'Autores' => '',
            'Quantidade de Avaliações' => 0,
            'Nota Final' => '',
        ], $worksRows[1]);

        $evaluationRows = array_values($sheets['Avaliações']);
        $this->assertCount(2, $evaluationRows);
        $this->assertSame([
            'Código' => 'TRB-001',
            'Nome do Trabalho' => 'Manejo Agroecológico',
            'Nome do Avaliador' => 'Avaliadora Um',
            'Metodologia' => '3,50',
            'Apresentação' => '2,00',
            'Nota Final (2)' => '1,50',
            'Nota Final' => '7,00',
            'Observações' => 'Metodologia consistente.',
        ], $evaluationRows[0]);
        $this->assertSame([
            'Código' => 'TRB-001',
            'Nome do Trabalho' => 'Manejo Agroecológico',
            'Nome do Avaliador' => 'Avaliador Dois',
            'Metodologia' => '4,50',
            'Apresentação' => '2,50',
            'Nota Final (2)' => '',
            'Nota Final' => '8,00',
            'Observações' => '',
        ], $evaluationRows[1]);
    }

    public function test_export_handles_empty_symposium_and_symposium_without_evaluations(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $emptySymposium = Symposium::factory()->create(['name' => 'Vazio', 'edition' => '2026']);
        $emptyResponse = $this->actingAs($admin)->get(route('admin.symposia.ranking.export', $emptySymposium));
        $emptyResponse->assertOk();

        /** @var BinaryFileResponse $emptyBase */
        $emptyBase = $emptyResponse->baseResponse;
        $emptyPath = $emptyBase->getFile()->getPathname();

        try {
            $emptySheets = (new FastExcel)->withSheetsNames()->importSheets($emptyPath);
            $emptyRawSheets = (new FastExcel)->withoutHeaders()->withSheetsNames()->importSheets($emptyPath);
        } finally {
            @unlink($emptyPath);
        }

        $this->assertSame(['Trabalhos', 'Avaliações'], $emptySheets->keys()->all());
        $this->assertSame([], $emptySheets['Trabalhos']);
        $this->assertSame([], $emptySheets['Avaliações']);
        $this->assertSame(
            ['Código', 'Nome do Trabalho', 'Autores', 'Quantidade de Avaliações', 'Nota Final'],
            $emptyRawSheets['Trabalhos'][0],
        );
        $this->assertSame(
            ['Código', 'Nome do Trabalho', 'Nome do Avaliador', 'Nota Final', 'Observações'],
            $emptyRawSheets['Avaliações'][0],
        );

        $noEvalSymposium = Symposium::factory()->active()->create(['name' => 'Sem Notas', 'edition' => '2026']);
        Criterion::factory()->for($noEvalSymposium)->create(['name' => 'Clareza', 'max_score' => '10.00', 'display_order' => 1]);
        Work::factory()->for($noEvalSymposium)->create(['code' => 'TRB-099', 'title' => 'Trabalho Pendente']);

        $noEvalResponse = $this->actingAs($admin)->get(route('admin.symposia.ranking.export', $noEvalSymposium));
        $noEvalResponse->assertOk();

        /** @var BinaryFileResponse $noEvalBase */
        $noEvalBase = $noEvalResponse->baseResponse;
        $noEvalPath = $noEvalBase->getFile()->getPathname();

        try {
            $noEvalSheets = (new FastExcel)->withSheetsNames()->importSheets($noEvalPath);
            $noEvalRawSheets = (new FastExcel)->withoutHeaders()->withSheetsNames()->importSheets($noEvalPath);
        } finally {
            @unlink($noEvalPath);
        }

        $this->assertSame(['Trabalhos', 'Avaliações'], $noEvalSheets->keys()->all());
        $this->assertSame('TRB-099', $noEvalSheets['Trabalhos'][0]['Código']);
        $this->assertSame('Trabalho Pendente', $noEvalSheets['Trabalhos'][0]['Nome do Trabalho']);
        $this->assertSame(0, $noEvalSheets['Trabalhos'][0]['Quantidade de Avaliações']);
        $this->assertSame('', $noEvalSheets['Trabalhos'][0]['Nota Final']);
        $this->assertSame([], $noEvalSheets['Avaliações']);
        $this->assertSame(
            ['Código', 'Nome do Trabalho', 'Nome do Avaliador', 'Clareza', 'Nota Final', 'Observações'],
            $noEvalRawSheets['Avaliações'][0],
        );
    }

    public function test_non_admin_and_guest_cannot_export_results(): void
    {
        $symposium = Symposium::factory()->active()->create();

        $this->get(route('admin.symposia.ranking.export', $symposium))
            ->assertRedirect(route('login'));

        $evaluator = User::factory()->evaluator()->create();

        $this->actingAs($evaluator)
            ->get(route('admin.symposia.ranking.export', $symposium))
            ->assertForbidden();
    }

    public function test_export_queries_do_not_grow_with_number_of_works(): void
    {
        $symposium = Symposium::factory()->active()->create();
        $criterion = Criterion::factory()->for($symposium)->create(['name' => 'Critério Único', 'max_score' => '10.00']);
        $evaluator = User::factory()->evaluator()->create();

        foreach (range(1, 5) as $number) {
            $this->createEvaluatedWork($symposium, $criterion, $evaluator, 'EXP-'.$number);
        }

        $smallCount = $this->countExportQueries($symposium);

        foreach (range(6, 30) as $number) {
            $this->createEvaluatedWork($symposium, $criterion, $evaluator, 'EXP-'.$number);
        }

        $largeCount = $this->countExportQueries($symposium);

        $this->assertSame($smallCount, $largeCount);
    }

    private function createEvaluatedWork(Symposium $symposium, Criterion $criterion, User $evaluator, string $code): void
    {
        $work = Work::factory()->for($symposium)->create(['code' => $code]);
        $assignment = Assignment::factory()->create(['work_id' => $work->id, 'evaluator_id' => $evaluator->id]);
        $evaluation = Evaluation::factory()->for($assignment)->create(['total_score' => '8.50']);
        EvaluationScore::factory()->create(['evaluation_id' => $evaluation->id, 'criterion_id' => $criterion->id, 'score' => '8.50']);
    }

    private function countExportQueries(Symposium $symposium): int
    {
        $count = 0;
        DB::listen(function (QueryExecuted $query) use (&$count): void {
            if (
                str_contains($query->sql, 'works')
                || str_contains($query->sql, 'presenters')
                || str_contains($query->sql, 'assignments')
                || str_contains($query->sql, 'evaluations')
                || str_contains($query->sql, 'evaluation_scores')
                || str_contains($query->sql, 'criteria')
                || str_contains($query->sql, 'users')
            ) {
                $count++;
            }
        });

        $path = sys_get_temp_dir().'/simposio-export-query-test-'.Str::uuid().'.xlsx';

        try {
            app(SymposiumResultsExport::class)->exportToFile($symposium, $path);
        } finally {
            @unlink($path);
        }

        return $count;
    }
}
