<?php

namespace Database\Seeders;

use App\Enums\SymposiumStatus;
use App\Models\Assignment;
use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\EvaluationScore;
use App\Models\Presenter;
use App\Models\Symposium;
use App\Models\ThematicArea;
use App\Models\User;
use App\Models\Work;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DemoSymposiumSeeder extends Seeder
{
    private const ACTIVE_NAME = 'Simpósio Demonstrativo de Pesquisa';

    private const EDITION = '2026';

    public function run(): void
    {
        if (! app()->isLocal()) {
            return;
        }

        $this->call(RoleSeeder::class);
        $evaluators = $this->evaluators();
        $active = $this->symposium(self::ACTIVE_NAME, SymposiumStatus::Active);
        $active->evaluators()->syncWithoutDetaching(collect($evaluators)->pluck('id')->all());
        $criteria = $this->criteria($active, [
            ['Coerência', '2.00'],
            ['Domínio no Assunto', '3.00'],
            ['Metodologia', '3.00'],
            ['Apresentação Visual', '2.00'],
        ]);
        $activeArea = $this->thematicArea($active);
        for ($workNumber = 1; $workNumber <= 12; $workNumber++) {
            $work = $this->work($active, $activeArea, sprintf('DEMO-%02d', $workNumber), 'Trabalho demonstrativo '.$workNumber);
            Presenter::query()->updateOrCreate(
                ['work_id' => $work->id, 'name' => 'Apresentador '.$workNumber],
                ['email' => sprintf('apresentador.%02d@simposio.local', $workNumber), 'institution' => 'Universidade Federal', 'is_main' => true],
            );

            $assignmentCount = $workNumber % 3 === 0 ? 3 : 2;
            for ($offset = 0; $offset < $assignmentCount; $offset++) {
                $evaluatorIndex = ($workNumber + $offset - 1) % 4;
                $assignment = Assignment::query()->firstOrCreate([
                    'work_id' => $work->id,
                    'evaluator_id' => $evaluators[$evaluatorIndex]->id,
                ]);

                if ($workNumber % 4 !== 0 || $offset !== 0) {
                    $this->evaluation($assignment, $criteria, 'Avaliação demonstrativa concluída.');
                }
            }
        }

        $draft = $this->symposium('Simpósio Demonstrativo em Planejamento', SymposiumStatus::Draft, '2027');
        $draft->evaluators()->syncWithoutDetaching(collect($evaluators)->pluck('id')->all());
        $this->criteria($draft, [['Critério em configuração', '3.00']]);

        $closed = $this->symposium('Simpósio Demonstrativo Encerrado', SymposiumStatus::Closed, '2025');
        $closed->evaluators()->syncWithoutDetaching(collect($evaluators)->pluck('id')->all());
        $closedCriteria = $this->criteria($closed, [
            ['Coerência', '2.00'],
            ['Domínio no Assunto', '3.00'],
            ['Metodologia', '3.00'],
            ['Apresentação Visual', '2.00'],
        ]);
        $closedArea = $this->thematicArea($closed);
        foreach (range(1, 3) as $workNumber) {
            $work = $this->work($closed, $closedArea, sprintf('ENC-%02d', $workNumber), 'Trabalho encerrado '.$workNumber);
            Presenter::query()->updateOrCreate(
                ['work_id' => $work->id, 'name' => 'Apresentador Encerrado '.$workNumber],
                ['email' => null, 'institution' => 'Universidade Federal', 'is_main' => true],
            );
            foreach (array_slice($evaluators, 0, 2) as $evaluator) {
                $assignment = Assignment::query()->firstOrCreate([
                    'work_id' => $work->id,
                    'evaluator_id' => $evaluator->id,
                ]);
                $this->evaluation($assignment, $closedCriteria, 'Resultado demonstrativo consolidado.');
            }
        }
    }

    /** @return array<int, User> */
    private function evaluators(): array
    {
        $evaluators = [];
        foreach (range(1, 5) as $number) {
            $active = $number <= 4;
            $email = sprintf('avaliador.demo%02d@simposio.local', $number);
            $evaluator = User::query()->firstOrCreate(
                ['email' => $email],
                ['name' => 'Avaliador Demonstração '.$number, 'password' => Hash::make('password'), 'is_active' => $active],
            );
            if ($evaluator->name !== 'Avaliador Demonstração '.$number || $evaluator->is_active !== $active) {
                $evaluator->forceFill(['name' => 'Avaliador Demonstração '.$number, 'is_active' => $active])->save();
            }
            $evaluator->syncRoles([Role::query()->where('name', 'evaluator')->where('guard_name', 'web')->firstOrFail()]);
            $evaluators[] = $evaluator;
        }

        return $evaluators;
    }

    private function symposium(string $name, SymposiumStatus $status, string $edition = self::EDITION): Symposium
    {
        $symposium = Symposium::query()->firstOrCreate(
            ['name' => $name, 'edition' => $edition],
            ['start_date' => $edition.'-10-15', 'end_date' => $edition.'-10-17'],
        );
        $symposium->forceFill([
            'start_date' => $edition.'-10-15',
            'end_date' => $edition.'-10-17',
            'status' => $status,
        ])->save();

        return $symposium;
    }

    /** @param array<int, array{string, string}> $definitions
     * @return array<int, Criterion>
     */
    private function criteria(Symposium $symposium, array $definitions): array
    {
        $criteria = [];
        foreach ($definitions as $index => [$name, $score]) {
            $criteria[] = Criterion::query()->updateOrCreate(
                ['symposium_id' => $symposium->id, 'name' => $name],
                ['description' => 'Orientação demonstrativa para '.$name.'.', 'max_score' => $score, 'display_order' => $index + 1],
            );
        }

        return $criteria;
    }

    private function thematicArea(Symposium $symposium): ThematicArea
    {
        return ThematicArea::query()->updateOrCreate(
            ['symposium_id' => $symposium->id, 'normalized_name' => 'pesquisa aplicada'],
            ['name' => 'Pesquisa aplicada'],
        );
    }

    private function work(Symposium $symposium, ThematicArea $area, string $code, string $title): Work
    {
        return Work::query()->updateOrCreate(
            ['symposium_id' => $symposium->id, 'code' => $code],
            ['title' => $title, 'thematic_area_id' => $area->id],
        );
    }

    /** @param array<int, Criterion> $criteria */
    private function evaluation(Assignment $assignment, array $criteria, string $comments): void
    {
        $evaluation = Evaluation::query()->updateOrCreate(
            ['assignment_id' => $assignment->id],
            ['total_score' => '8.00', 'comments' => $comments],
        );
        $scores = ['1.50', '2.00', '2.50', '2.00'];
        foreach ($criteria as $index => $criterion) {
            EvaluationScore::query()->updateOrCreate(
                ['evaluation_id' => $evaluation->id, 'criterion_id' => $criterion->id],
                ['score' => $scores[$index] ?? '1.00'],
            );
        }
    }
}
