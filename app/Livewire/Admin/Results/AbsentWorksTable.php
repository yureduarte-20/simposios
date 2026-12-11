<?php

namespace App\Livewire\Admin\Results;

use App\Models\Symposium;
use App\Services\Results\SymposiumResults;
use Illuminate\View\View;
use Livewire\Component;

class AbsentWorksTable extends Component
{
    public Symposium $symposium;

    public function render(SymposiumResults $results): View
    {
        return view('livewire.admin.results.absent-works-table', [
            'absentWorks' => $results->absentWorks($this->symposium),
        ]);
    }
}
