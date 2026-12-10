<?php

namespace App\Actions\Assignments;

use App\Models\Assignment;
use App\Models\Symposium;
use App\Models\User;
use App\Models\Work;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SyncAssignments
{
    /** @param array<int, int|string> $workIds */
    public function forEvaluator(Symposium $symposium, User $evaluator, array $workIds): void
    {
        DB::transaction(function () use ($symposium, $evaluator, $workIds): void {
            $lockedSymposium = Symposium::query()->lockForUpdate()->findOrFail($symposium->id);
            $this->assertEditable($lockedSymposium);
            $evaluator->refresh();
            if (! $evaluator->hasRole('evaluator')) {
                throw ValidationException::withMessages(['evaluator' => 'Selecione um avaliador válido.']);
            }
            if (! $lockedSymposium->evaluators()->whereKey($evaluator->id)->exists()) {
                throw ValidationException::withMessages([
                    'evaluator' => 'Este avaliador não está vinculado a este simpósio. Vincule-o na aba Avaliadores antes de distribuir trabalhos.',
                ]);
            }

            $workIds = array_values(array_unique(array_map('intval', $workIds)));
            $works = $lockedSymposium->works()->whereIn('id', $workIds)->get();
            if ($works->count() !== count($workIds)) {
                throw ValidationException::withMessages(['workIds' => 'Um ou mais trabalhos não pertencem a este simpósio.']);
            }

            $existing = Assignment::query()
                ->where('evaluator_id', $evaluator->id)
                ->whereHas('work', fn ($query) => $query->where('symposium_id', $lockedSymposium->id))
                ->with(['work', 'evaluator', 'evaluation'])
                ->get();
            $this->assertRemovalsAreNotEvaluated($existing->whereNotIn('work_id', $works->modelKeys()));
            $newWorkIds = array_diff($works->modelKeys(), $existing->pluck('work_id')->all());
            if (! $evaluator->is_active && $newWorkIds !== []) {
                throw ValidationException::withMessages(['evaluator' => 'Selecione um avaliador ativo para novas atribuições.']);
            }

            foreach ($works as $work) {
                Assignment::query()->firstOrCreate([
                    'work_id' => $work->id,
                    'evaluator_id' => $evaluator->id,
                ]);
            }
            Assignment::query()->whereIn('id', $existing->whereNotIn('work_id', $works->modelKeys())->modelKeys())->delete();
        });
    }

    /** @param array<int, int|string> $evaluatorIds */
    public function forWork(Work $work, array $evaluatorIds): void
    {
        DB::transaction(function () use ($work, $evaluatorIds): void {
            $workRecord = Work::query()->findOrFail($work->id);
            $symposium = Symposium::query()->lockForUpdate()->findOrFail($workRecord->symposium_id);
            $this->assertEditable($symposium);
            $lockedWork = Work::query()->lockForUpdate()->findOrFail($workRecord->id);

            $evaluatorIds = array_values(array_unique(array_map('intval', $evaluatorIds)));
            $existingIds = $lockedWork->evaluators()->pluck('users.id')->map(fn ($id) => (int) $id)->all();
            $allowedIds = $symposium->evaluators()->evaluators()->active()->whereIn('users.id', $evaluatorIds)->pluck('users.id')->map(fn ($id) => (int) $id)->all();
            $grandfatheredIds = array_values(array_intersect($existingIds, $evaluatorIds));
            if (count(array_unique([...$allowedIds, ...$grandfatheredIds])) !== count($evaluatorIds)) {
                throw ValidationException::withMessages(['evaluatorIds' => 'Selecione somente avaliadores ativos vinculados a este simpósio ou vínculos já existentes.']);
            }

            $this->assertRemovalsAreNotEvaluated($lockedWork->assignments()->with(['evaluator', 'work'])->whereNotIn('evaluator_id', $evaluatorIds)->get());
            $lockedWork->evaluators()->sync($evaluatorIds);
        });
    }

    private function assertRemovalsAreNotEvaluated(iterable $assignments): void
    {
        foreach ($assignments as $assignment) {
            if ($assignment->evaluation()->exists()) {
                throw ValidationException::withMessages([
                    'form' => "Não é possível remover {$assignment->evaluator->name} de {$assignment->work->title}: a avaliação já foi registrada.",
                ]);
            }
        }
    }

    private function assertActiveEvaluator(User $evaluator): void
    {
        if (! $evaluator->is_active || ! $evaluator->hasRole('evaluator')) {
            throw ValidationException::withMessages(['evaluator' => 'Selecione um avaliador ativo.']);
        }
    }

    private function assertEditable(Symposium $symposium): void
    {
        if ($symposium->status->isReadOnly()) {
            throw ValidationException::withMessages(['form' => 'Simpósios encerrados não permitem alterar a distribuição.']);
        }
    }
}
