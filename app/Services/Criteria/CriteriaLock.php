<?php

namespace App\Services\Criteria;

use App\Enums\SymposiumStatus;
use App\Models\Symposium;

class CriteriaLock
{
    public const MESSAGE = 'Os critérios não podem ter a pontuação alterada ou ser removidos porque o simpósio já está ativo ou possui avaliações registradas.';

    public function canChangeStructure(Symposium $symposium): bool
    {
        return $symposium->status === SymposiumStatus::Draft && ! $symposium->hasEvaluations();
    }

    public function canEditDetails(Symposium $symposium): bool
    {
        return $symposium->status !== SymposiumStatus::Closed;
    }
}
