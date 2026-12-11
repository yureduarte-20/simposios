<?php

namespace App\Data\Results;

use App\Models\Work;
use Brick\Math\BigDecimal;

readonly class WorkResult
{
    /**
     * @param  array<int, array{evaluator: string, is_self_assigned: bool, total: BigDecimal, comments: ?string, scores: array<int, array{criterion_id: int, criterion: string, score: BigDecimal}>}>  $evaluations
     */
    public function __construct(
        public ?int $position,
        public Work $work,
        public string $presenterNames,
        public int $receivedCount,
        public int $expectedCount,
        public ?BigDecimal $finalScore,
        public array $evaluations,
        public bool $isTied = false,
    ) {}
}
