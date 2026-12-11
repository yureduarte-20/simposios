<?php

namespace App\Data\Results;

readonly class ProgressSummary
{
    public function __construct(
        public int $totalWorks,
        public int $totalAssignments,
        public int $completedEvaluations,
        public int $pendingEvaluations,
        public int $completionPercent,
        public int $evaluatedWorks = 0,
        public int $pendingWorks = 0,
        public int $absentWorks = 0,
    ) {}
}
