<?php

namespace App\Livewire\Admin\Results;

use App\Models\Symposium;
use App\Services\Results\SymposiumResults;
use Illuminate\View\View;
use Livewire\Component;

class ProgressCards extends Component
{
    public Symposium $symposium;

    public function render(SymposiumResults $results): View
    {
        return view('livewire.admin.results.progress-cards', [
            'summary' => $results->summary($this->symposium),
        ]);
    }
}
