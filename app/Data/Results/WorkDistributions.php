<?php

namespace App\Data\Results;

use Illuminate\Support\Collection;

readonly class WorkDistributions
{
    /**
     * @param  Collection<int, DistributionItem>  $byThematicArea
     * @param  Collection<int, DistributionItem>  $byLocation
     */
    public function __construct(
        public int $totalWorks,
        public Collection $byThematicArea,
        public Collection $byLocation,
    ) {}
}
