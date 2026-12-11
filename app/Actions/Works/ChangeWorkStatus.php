<?php

namespace App\Actions\Works;

use App\Enums\SymposiumStatus;
use App\Enums\WorkStatus;
use App\Models\Symposium;
use App\Models\User;
use App\Models\Work;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChangeWorkStatus
{
    public function markAbsent(Work $work, User $actor): Work
    {
        return DB::transaction(function () use ($work, $actor): Work {
            $workRecord = Work::query()->findOrFail($work->id);
            $lockedSymposium = Symposium::query()->lockForUpdate()->findOrFail($workRecord->symposium_id);
            $lockedWork = Work::query()->lockForUpdate()->findOrFail($workRecord->id);

            $freshActor = User::query()->find($actor->id);
            if (! $freshActor) {
                throw new AuthorizationException('Ação não permitida.');
            }

            if ($freshActor->hasRole('admin')) {
                if ($lockedSymposium->status->isReadOnly()) {
                    throw ValidationException::withMessages([
                        'form' => 'Simpósios encerrados não permitem alterar o status dos trabalhos.',
                    ]);
                }
            } elseif ($freshActor->is_active && $freshActor->hasRole('evaluator')) {
                if (! $lockedSymposium->evaluators()->whereKey($freshActor->id)->exists()) {
                    throw new AuthorizationException('Você não está vinculado a este simpósio.');
                }

                if (! $lockedSymposium->status->acceptsEvaluations()) {
                    throw new AuthorizationException(
                        $lockedSymposium->status === SymposiumStatus::Draft
                            ? 'Este simpósio ainda não foi aberto para avaliações.'
                            : 'Este simpósio está encerrado e não aceita alterações.'
                    );
                }
            } else {
                throw new AuthorizationException('Você não possui permissão para declarar ausência.');
            }

            $lockedWork->forceFill(['status' => WorkStatus::Absent])->save();

            return $lockedWork;
        });
    }

    public function reactivate(Work $work, User $actor): Work
    {
        return DB::transaction(function () use ($work, $actor): Work {
            $workRecord = Work::query()->findOrFail($work->id);
            $lockedSymposium = Symposium::query()->lockForUpdate()->findOrFail($workRecord->symposium_id);
            $lockedWork = Work::query()->lockForUpdate()->findOrFail($workRecord->id);

            $freshActor = User::query()->find($actor->id);
            if (! $freshActor || ! $freshActor->hasRole('admin')) {
                throw new AuthorizationException('Apenas administradores podem reativar um trabalho.');
            }

            if ($lockedSymposium->status->isReadOnly()) {
                throw ValidationException::withMessages([
                    'form' => 'Simpósios encerrados não permitem reativar trabalhos.',
                ]);
            }

            $lockedWork->forceFill(['status' => WorkStatus::Active])->save();

            return $lockedWork;
        });
    }
}
