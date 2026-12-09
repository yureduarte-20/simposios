<?php

namespace App\Livewire\Admin\Results;

use App\Models\Symposium;
use App\Services\Results\SymposiumResults;
use Illuminate\View\View;
use Livewire\Component;

class WorkDistributionCharts extends Component
{
    public Symposium $symposium;

    public function render(SymposiumResults $results): View
    {
        $distributions = $results->distributions($this->symposium);

        return view('livewire.admin.results.work-distribution-charts', [
            'distributions' => $distributions,
            'thematicAreaChart' => [
                'labels' => $distributions->byThematicArea->pluck('label')->all(),
                'series' => $distributions->byThematicArea->pluck('count')->all(),
                'total' => $distributions->totalWorks,
            ],
            'locationChart' => [
                'labels' => $distributions->byLocation->pluck('label')->all(),
                'series' => $distributions->byLocation->pluck('count')->all(),
                'total' => $distributions->totalWorks,
            ],
        ]);
    }
}
