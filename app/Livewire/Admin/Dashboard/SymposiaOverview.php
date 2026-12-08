<?php

namespace App\Livewire\Admin\Dashboard;

use App\Models\Symposium;
use App\Services\Results\SymposiumResults;
use Illuminate\View\View;
use Livewire\Component;

class SymposiaOverview extends Component
{
    public function render(SymposiumResults $results): View
    {
        $symposia = Symposium::query()
            ->withCount('works')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Symposium $symposium): array => [
                'symposium' => $symposium,
                'summary' => $results->summary($symposium),
            ]);

        return view('livewire.admin.dashboard.symposia-overview', compact('symposia'));
    }
}
