<?php

namespace App\Actions\Symposia;

use App\Models\Assignment;
use App\Models\Symposium;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageSymposiumEvaluators
{
    public function attach(Symposium $symposium, User $evaluator): void
    {
        DB::transaction(function () use ($symposium, $evaluator): void {
            $lockedSymposium = Symposium::query()->lockForUpdate()->findOrFail($symposium->id);
            $this->assertEditable($lockedSymposium);

            $freshEvaluator = User::query()->findOrFail($evaluator->id);
            if (! $freshEvaluator->is_active || ! $freshEvaluator->hasRole('evaluator')) {
                throw ValidationException::withMessages([
                    'form' => 'Selecione um avaliador ativo com perfil de avaliador para vincular ao simpósio.',
                ]);
            }

            $lockedSymposium->evaluators()->syncWithoutDetaching([$freshEvaluator->id]);
        });
    }

    public function detach(Symposium $symposium, User $evaluator): void
    {
        DB::transaction(function () use ($symposium, $evaluator): void {
            $lockedSymposium = Symposium::query()->lockForUpdate()->findOrFail($symposium->id);
            $this->assertEditable($lockedSymposium);

            $assignmentsQuery = Assignment::query()
                ->where('evaluator_id', $evaluator->id)
                ->whereHas('work', fn ($query) => $query->where('symposium_id', $lockedSymposium->id));

            if ((clone $assignmentsQuery)->whereHas('evaluation')->exists()) {
                throw ValidationException::withMessages([
                    'form' => "Não é possível remover {$evaluator->name} deste simpósio: há avaliações já concluídas por este avaliador.",
                ]);
            }

            $assignmentsQuery->delete();
            $lockedSymposium->evaluators()->detach($evaluator->id);
        });
    }

    private function assertEditable(Symposium $symposium): void
    {
        if ($symposium->status->isReadOnly()) {
            throw ValidationException::withMessages([
                'form' => 'Simpósios encerrados não permitem alterar os avaliadores vinculados.',
            ]);
        }
    }
}
