<?php

namespace App\Livewire\Admin\Works;

use App\Actions\Works\DeleteWork;
use App\Models\Symposium;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class WorkTable extends Component
{
    use WithPagination;

    public Symposium $symposium;

    public string $search = '';

    public string $area = '';

    public string $presentationType = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedArea(): void
    {
        $this->resetPage();
    }

    public function updatedPresentationType(): void
    {
        $this->resetPage();
    }

    public function delete(int $workId, DeleteWork $deleteWork): void
    {
        $work = $this->symposium->works()->findOrFail($workId);

        try {
            $deleteWork->handle($work);
            $this->dispatch('component::show-toast', message: 'Trabalho removido.', type: 'success');
        } catch (ValidationException $exception) {
            $this->addError('form', $exception->errors()['form'][0] ?? 'Não foi possível remover o trabalho.');
        }
    }

    public function render(): View
    {
        $term = Str::lower(trim($this->search));
        $works = $this->symposium->works()
            ->with(['presenters', 'mainPresenter', 'thematicArea'])
            ->withCount([
                'evaluators',
                'assignments as self_assigned_count' => fn (Builder $query) => $query->where('is_self_assigned', true),
            ])
            ->when($term !== '', function (Builder $query) use ($term): void {
                $like = '%'.$term.'%';
                $query->where(function (Builder $sub) use ($like): void {
                    $sub->whereRaw('LOWER(title) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(code) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(type_presentation) LIKE ?', [$like])
                        ->orWhereHas('presenters', fn (Builder $presenters) => $presenters->whereRaw('LOWER(name) LIKE ?', [$like]))
                        ->orWhereHas('thematicArea', fn (Builder $areas) => $areas->whereRaw('LOWER(name) LIKE ?', [$like]));
                });
            })
            ->when($this->area !== '', fn (Builder $query) => $query->where('thematic_area_id', $this->area))
            ->when($this->presentationType !== '', function (Builder $query): void {
                if ($this->presentationType === '__none__') {
                    $query->where(fn (Builder $sub) => $sub->whereNull('type_presentation')->orWhereRaw("TRIM(type_presentation) = ''"));

                    return;
                }

                $query->where('type_presentation', $this->presentationType);
            })
            ->orderBy('code')->orderBy('title')->paginate(10);

        $presentationTypes = $this->symposium->works()
            ->whereNotNull('type_presentation')
            ->pluck('type_presentation')
            ->map(fn (string $type): string => trim(preg_replace('/\s+/u', ' ', $type) ?? ''))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        return view('livewire.admin.works.work-table', [
            'works' => $works,
            'areas' => $this->symposium->thematicAreas()->get(),
            'presentationTypes' => $presentationTypes,
            'readOnly' => $this->symposium->fresh()->status->isReadOnly(),
        ]);
    }
}
