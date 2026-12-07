<?php

namespace App\Actions\Symposia;

use App\Enums\SymposiumStatus;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\Symposium;
use App\Services\Criteria\CriteriaBudget;
use App\Support\Decimal;
use Illuminate\Support\Facades\DB;

class ChangeSymposiumStatus
{
    public function __construct(private readonly CriteriaBudget $budget) {}

    public function handle(Symposium $symposium, SymposiumStatus $to): Symposium
    {
        return DB::transaction(function () use ($symposium, $to): Symposium {
            /** @var Symposium $locked */
            $locked = Symposium::query()->lockForUpdate()->findOrFail($symposium->id);

            $allowed = ($locked->status === SymposiumStatus::Draft && $to === SymposiumStatus::Active)
                || ($locked->status === SymposiumStatus::Active && $to === SymposiumStatus::Closed);

            if (! $allowed) {
                throw InvalidStatusTransitionException::notAllowed();
            }

            if ($locked->status === SymposiumStatus::Draft && ! $this->budget->isComplete($locked)) {
                throw InvalidStatusTransitionException::criteriaIncomplete(
                    Decimal::format($this->budget->allocated($locked)),
                );
            }

            $locked->forceFill(['status' => $to])->save();

            return $locked;
        });
    }
}
