<?php

namespace App\Livewire\Admin\Criteria;

use App\Models\Criterion;
use App\Models\Symposium;
use App\Rules\WithinCriteriaBudget;
use App\Services\Criteria\CriteriaBudget;
use App\Services\Criteria\CriteriaLock;
use App\Support\Decimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Component;

class CriteriaManager extends Component
{
    public Symposium $symposium;

    public ?int $editingId = null;

    public string $name = '';

    public string $description = '';

    public string $max_score = '';

    public function save(CriteriaBudget $budget, CriteriaLock $lock): void
    {
        $currentSymposium = Symposium::query()->findOrFail($this->symposium->id);
        if (! $lock->canEditDetails($currentSymposium)) {
            $this->addError('form', 'Simpósios encerrados não permitem alterações nos critérios.');

            return;
        }

        $currentCriterion = $this->editingId !== null
            ? $currentSymposium->criteria()->findOrFail($this->editingId)
            : null;
        $scoreChanged = $currentCriterion === null
            || ! Decimal::isValid($this->max_score)
            || ! Decimal::parse($this->max_score)->isEqualTo($currentCriterion->max_score);
        if ($scoreChanged && ! $lock->canChangeStructure($currentSymposium)) {
            $this->addError('form', CriteriaLock::MESSAGE);

            return;
        }

        $validated = $this->validate(
            rules: [
                'name' => ['required', 'string', 'max:150'],
                'description' => ['nullable', 'string'],
                'max_score' => ['required', new WithinCriteriaBudget($this->symposium, $this->editingId)],
            ],
            messages: [
                'name.required' => 'Informe o nome do critério.',
                'name.max' => 'O nome do critério deve ter no máximo 150 caracteres.',
                'max_score.required' => 'Informe a nota máxima do critério.',
            ],
        );

        $trimmedDescription = trim((string) ($validated['description'] ?? ''));
        $maxScore = Decimal::parse((string) $validated['max_score']);

        DB::transaction(function () use ($budget, $lock, $maxScore, $trimmedDescription, $validated): void {
            $symposium = Symposium::query()->lockForUpdate()->findOrFail($this->symposium->id);
            $criterion = $this->editingId !== null
                ? $symposium->criteria()->findOrFail($this->editingId)
                : null;
            $structuralChange = $criterion === null || ! $maxScore->isEqualTo($criterion->max_score);

            if (! $lock->canEditDetails($symposium)) {
                $this->addError('form', 'Simpósios encerrados não permitem alterações nos critérios.');

                return;
            }

            if ($structuralChange && ! $lock->canChangeStructure($symposium)) {
                $this->addError('form', CriteriaLock::MESSAGE);

                return;
            }

            if ($structuralChange && ! $budget->canAllocate($symposium, $maxScore, $criterion?->id)) {
                $this->addError('max_score', 'A soma dos critérios não pode ultrapassar 10,00. Saldo disponível: '.Decimal::format($budget->remaining($symposium, $criterion?->id)).'.');

                return;
            }

            $payload = [
                'name' => trim($validated['name']),
                'description' => $trimmedDescription === '' ? null : $trimmedDescription,
                'max_score' => $maxScore,
            ];

            if ($criterion !== null) {
                $criterion->update($payload);
            } else {
                $symposium->criteria()->create([
                    ...$payload,
                    'display_order' => $budget->nextDisplayOrder($symposium),
                ]);
            }
        });

        $this->reset(['editingId', 'name', 'description', 'max_score']);
        $this->resetValidation();

        $this->dispatch('component::show-toast', message: 'Critério salvo.', type: 'success');
    }

    public function edit(int $criterionId): void
    {
        if ($this->symposium->status->isReadOnly()) {
            return;
        }

        /** @var Criterion $criterion */
        $criterion = $this->symposium->criteria()->findOrFail($criterionId);

        $this->editingId = $criterion->id;
        $this->name = $criterion->name;
        $this->description = $criterion->description ?? '';
        $this->max_score = Decimal::format($criterion->max_score);
        $this->resetValidation();
    }

    public function cancelEdit(): void
    {
        $this->reset(['editingId', 'name', 'description', 'max_score']);
        $this->resetValidation();
    }

    public function delete(int $criterionId, CriteriaLock $lock): void
    {
        $deletedName = null;
        DB::transaction(function () use ($criterionId, $lock, &$deletedName): void {
            $symposium = Symposium::query()->lockForUpdate()->findOrFail($this->symposium->id);
            if (! $lock->canChangeStructure($symposium)) {
                $this->addError('form', $symposium->status->isReadOnly() ? 'Simpósios encerrados não permitem alterações nos critérios.' : CriteriaLock::MESSAGE);

                return;
            }

            $criterion = $symposium->criteria()->findOrFail($criterionId);
            $deletedName = $criterion->name;
            $criterion->delete();
        });

        if ($deletedName === null) {
            return;
        }

        if ($this->editingId === $criterionId) {
            $this->cancelEdit();
        }

        $this->dispatch('component::show-toast', message: 'Critério removido.', type: 'success');
    }

    public function move(int $criterionId, string $direction): void
    {
        $symposium = Symposium::query()->findOrFail($this->symposium->id);
        if ($symposium->status->isReadOnly() || ! in_array($direction, ['up', 'down'], true)) {
            return;
        }

        DB::transaction(function () use ($symposium, $criterionId, $direction): void {
            $symposium = Symposium::query()->lockForUpdate()->findOrFail($symposium->id);
            if ($symposium->status->isReadOnly()) {
                return;
            }
            $criteria = $symposium->criteria()->get()->values();
            $currentIndex = $criteria->search(fn (Criterion $item): bool => $item->id === $criterionId);

            if ($currentIndex === false) {
                throw (new ModelNotFoundException)->setModel(Criterion::class, [$criterionId]);
            }

            $targetIndex = $direction === 'up' ? $currentIndex - 1 : $currentIndex + 1;

            if ($targetIndex < 0 || $targetIndex >= $criteria->count()) {
                return;
            }

            $items = $criteria->all();
            [$items[$currentIndex], $items[$targetIndex]] = [$items[$targetIndex], $items[$currentIndex]];

            foreach ($items as $position => $item) {
                $newOrder = $position + 1;
                if ($item->display_order !== $newOrder) {
                    $item->update(['display_order' => $newOrder]);
                }
            }
        });
    }

    public function render(CriteriaBudget $budget): View
    {
        $symposium = Symposium::query()->findOrFail($this->symposium->id);
        $criteria = $symposium->criteria()->get();
        $allocated = $budget->allocated($symposium);
        $remaining = $budget->remaining($symposium);
        $isComplete = $budget->isComplete($symposium);
        $progressPercent = min(
            100,
            max(0, $allocated->multipliedBy(10)->toScale(0, RoundingMode::Down)->toInt()),
        );

        return view('livewire.admin.criteria.criteria-manager', [
            'criteria' => $criteria,
            'allocated' => $allocated,
            'remaining' => $remaining,
            'isComplete' => $isComplete,
            'progressPercent' => $progressPercent,
            'readOnly' => $symposium->status->isReadOnly(),
        ]);
    }
}
