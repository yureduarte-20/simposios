<?php

namespace App\Data\Results;

readonly class DistributionItem
{
    public function __construct(
        public string $label,
        public int $count,
    ) {}
}
