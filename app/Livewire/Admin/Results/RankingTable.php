<?php

namespace App\Livewire\Admin\Results;

use App\Models\Symposium;
use App\Services\Results\SymposiumResults;
use App\Support\Decimal;
use Illuminate\View\View;
use Livewire\Component;

class RankingTable extends Component
{
    public Symposium $symposium;

    public array $expanded = [];

    public function toggle(int $workId): void
    {
        abort_unless($this->symposium->works()->whereKey($workId)->exists(), 404);

        if (isset($this->expanded[$workId])) {
            unset($this->expanded[$workId]);

            return;
        }

        $this->expanded[$workId] = true;
    }

    public function render(SymposiumResults $results): View
    {
        return view('livewire.admin.results.ranking-table', [
            'rankingGroups' => $results->rankingByPresentationType($this->symposium),
            'formatScore' => fn ($score): string => Decimal::format($score),
        ]);
    }
}
