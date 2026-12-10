<?php

namespace App\Policies;

use App\Enums\SymposiumStatus;
use App\Models\Assignment;
use App\Models\User;
use App\Models\Work;
use Illuminate\Auth\Access\Response;

class EvaluationPolicy
{
    public function view(User $user, Work $work): Response
    {
        if (! $user->is_active || ! $user->hasRole('evaluator') || ! Assignment::exists($work, $user)) {
            return Response::deny('Este trabalho não está na sua lista de avaliação.');
        }

        return Response::allow();
    }

    public function selfAssign(User $user, Work $work): Response
    {
        if (! $user->is_active || ! $user->hasRole('evaluator')) {
            return Response::deny('Este trabalho não está na sua lista de avaliação.');
        }

        $symposium = $work->relationLoaded('symposium')
            ? $work->symposium
            : $work->symposium()->first();

        if (! $symposium || ! $symposium->status->acceptsEvaluations()) {
            return $symposium?->status === SymposiumStatus::Draft
                ? Response::deny('Este simpósio ainda não foi aberto para avaliações.')
                : Response::deny('Este simpósio está encerrado e não aceita alterações.');
        }

        return Response::allow();
    }

    public function submit(User $user, Work $work): Response
    {
        $viewResponse = $this->view($user, $work);

        if ($viewResponse->denied()) {
            return $viewResponse;
        }

        $symposium = $work->relationLoaded('symposium')
            ? $work->symposium
            : $work->symposium()->first();

        if (! $symposium || ! $symposium->status->acceptsEvaluations()) {
            return $symposium?->status === SymposiumStatus::Draft
                ? Response::deny('Este simpósio ainda não foi aberto para avaliações.')
                : Response::deny('Este simpósio está encerrado e não aceita alterações.');
        }

        return Response::allow();
    }
}
