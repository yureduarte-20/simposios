<?php

namespace App\Data\Results;

use App\Models\Work;
use Brick\Math\BigDecimal;
use Carbon\CarbonInterface;

readonly class WorkEvaluationDetails
{
    /**
     * @param  array<int, array{
     *     evaluator_name: string,
     *     evaluator_email: string,
     *     is_self_assigned: bool,
     *     total: BigDecimal,
     *     comments: ?string,
     *     updated_at: ?CarbonInterface,
     *     scores: array<int, array{
     *         criterion_id: int,
     *         criterion: string,
     *         description: ?string,
     *         max_score: BigDecimal,
     *         score: ?BigDecimal
     *     }>
     * }>  $evaluations
     * @param  array<int, array{evaluator_name: string, evaluator_email: string, is_self_assigned: bool}>  $pendingEvaluators
     */
    public function __construct(
        public Work $work,
        public ?BigDecimal $finalScore,
        public int $receivedCount,
        public int $expectedCount,
        public int $pendingCount,
        public array $evaluations,
        public array $pendingEvaluators,
    ) {}
}
