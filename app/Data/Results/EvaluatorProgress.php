<?php

namespace App\Data\Results;

readonly class EvaluatorProgress
{
    public function __construct(
        public string $name,
        public int $assigned,
        public int $completed,
        public int $pending,
    ) {}
}
