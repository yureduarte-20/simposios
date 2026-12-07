<?php

namespace App\Livewire\Admin\Symposia;

use App\Enums\SymposiumStatus;
use App\Models\Symposium;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class SymposiumTable extends Component
{
    use WithPagination;

    public string $search = '';

    public string $status = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'status']);
        $this->resetPage();
    }

    public function render(): View
    {
        $searchTerm = Str::lower(trim($this->search));
        $statusFilter = SymposiumStatus::tryFrom($this->status);

        $symposia = Symposium::query()
            ->withCount(['criteria', 'works'])
            ->when($searchTerm !== '', function (Builder $query) use ($searchTerm): void {
                $like = '%'.$searchTerm.'%';
                $query->where(function (Builder $sub) use ($like): void {
                    $sub->whereRaw('LOWER(name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(edition) LIKE ?', [$like]);
                });
            })
            ->when(
                $statusFilter !== null,
                fn (Builder $query) => $query->withStatus($statusFilter),
            )
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate(10);

        return view('livewire.admin.symposia.symposium-table', [
            'symposia' => $symposia,
            'statuses' => SymposiumStatus::cases(),
            'hasFilters' => $searchTerm !== '' || $statusFilter !== null,
        ]);
    }
}
