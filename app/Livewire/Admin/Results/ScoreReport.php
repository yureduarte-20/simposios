<?php

namespace App\Livewire\Admin\Results;

use App\Models\Symposium;
use App\Services\Results\SymposiumResults;
use App\Support\Decimal;
use Illuminate\View\View;
use Livewire\Component;

class ScoreReport extends Component
{
    public Symposium $symposium;

    public function render(SymposiumResults $results): View
    {
        return view('livewire.admin.results.score-report', [
            'rankingGroups' => $results->rankingByPresentationType($this->symposium),
            'absentWorks' => $results->absentWorks($this->symposium),
            'formatScore' => fn ($score): string => Decimal::format($score),
        ]);
    }
}
