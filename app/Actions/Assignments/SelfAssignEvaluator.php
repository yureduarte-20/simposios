<?php

namespace App\Actions\Assignments;

use App\Enums\SymposiumStatus;
use App\Models\Assignment;
use App\Models\Symposium;
use App\Models\User;
use App\Models\Work;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class SelfAssignEvaluator
{
    public function handle(Work $work, User $evaluator): Assignment
    {
        return DB::transaction(function () use ($work, $evaluator): Assignment {
            $workRecord = Work::query()->findOrFail($work->id);
            $lockedSymposium = Symposium::query()->lockForUpdate()->findOrFail($workRecord->symposium_id);
            $lockedWork = Work::query()->lockForUpdate()->findOrFail($workRecord->id);

            $freshEvaluator = User::query()->find($evaluator->id);
            if (! $freshEvaluator || ! $freshEvaluator->is_active || ! $freshEvaluator->hasRole('evaluator')) {
                throw new AuthorizationException('Este trabalho não está na sua lista de avaliação.');
            }

            if (! $lockedSymposium->evaluators()->whereKey($freshEvaluator->id)->exists()) {
                throw new AuthorizationException('Você não está vinculado a este simpósio.');
            }

            if (! $lockedSymposium->status->acceptsEvaluations()) {
                throw new AuthorizationException(
                    $lockedSymposium->status === SymposiumStatus::Draft
                        ? 'Este simpósio ainda não foi aberto para avaliações.'
                        : 'Este simpósio está encerrado e não aceita alterações.'
                );
            }

            return Assignment::query()->firstOrCreate(
                [
                    'work_id' => $lockedWork->id,
                    'evaluator_id' => $freshEvaluator->id,
                ],
                [
                    'is_self_assigned' => true,
                ],
            );
        });
    }
}
