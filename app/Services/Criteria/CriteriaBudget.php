<?php

namespace App\Services\Criteria;

use App\Models\Criterion;
use App\Models\Symposium;
use App\Support\Decimal;
use Brick\Math\BigDecimal;

class CriteriaBudget
{
    public function allocated(Symposium $symposium, ?int $ignoreCriterionId = null): BigDecimal
    {
        $scores = $symposium->criteria()
            ->when(
                $ignoreCriterionId !== null,
                fn ($query) => $query->whereKeyNot($ignoreCriterionId),
            )
            ->get(['id', 'max_score'])
            ->map(fn (Criterion $criterion): BigDecimal => $criterion->max_score);

        return Decimal::sum($scores);
    }

    public function remaining(Symposium $symposium, ?int $ignoreCriterionId = null): BigDecimal
    {
        return Decimal::maxScore()->minus(
            $this->allocated($symposium, $ignoreCriterionId),
        );
    }

    public function canAllocate(Symposium $symposium, BigDecimal $maxScore, ?int $ignoreCriterionId = null): bool
    {
        if ($maxScore->isLessThan(Decimal::parse('0.01'))) {
            return false;
        }

        $projectedTotal = $this->allocated($symposium, $ignoreCriterionId)->plus($maxScore);

        return $projectedTotal->isLessThanOrEqualTo(Decimal::maxScore());
    }

    public function isComplete(Symposium $symposium): bool
    {
        return $this->allocated($symposium)->isEqualTo(Decimal::maxScore());
    }

    public function nextDisplayOrder(Symposium $symposium): int
    {
        $maxOrder = $symposium->criteria()->max('display_order');

        return $maxOrder !== null ? ((int) $maxOrder + 1) : 1;
    }
}
