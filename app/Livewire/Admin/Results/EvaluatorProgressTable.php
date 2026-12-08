<?php

namespace App\Livewire\Admin\Results;

use App\Models\Symposium;
use App\Services\Results\SymposiumResults;
use Illuminate\View\View;
use Livewire\Component;

class EvaluatorProgressTable extends Component
{
    public Symposium $symposium;

    public function render(SymposiumResults $results): View
    {
        return view('livewire.admin.results.evaluator-progress-table', [
            'evaluators' => $results->evaluatorProgress($this->symposium),
        ]);
    }
}
