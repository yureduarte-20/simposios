<?php

namespace App\Livewire\Admin\Symposia;

use App\Actions\Symposia\ChangeSymposiumStatus;
use App\Enums\SymposiumStatus;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\Symposium;
use App\Services\Criteria\CriteriaBudget;
use App\Support\Decimal;
use Illuminate\View\View;
use Livewire\Component;

class StatusActions extends Component
{
    public Symposium $symposium;

    public function change(string $to): void
    {
        $target = SymposiumStatus::tryFrom($to);

        if ($target === null) {
            $this->addError('status', 'Transição de status não permitida.');

            return;
        }

        try {
            app(ChangeSymposiumStatus::class)->handle($this->symposium, $target);
            $this->symposium->refresh();
            $this->dispatch('component::show-toast', message: 'Status do simpósio atualizado.', type: 'success');
        } catch (InvalidStatusTransitionException $exception) {
            $this->addError('status', $exception->getMessage());
        }
    }

    public function render(CriteriaBudget $budget): View
    {
        $allocated = $budget->allocated($this->symposium);
        $complete = $budget->isComplete($this->symposium);

        return view('livewire.admin.symposia.status-actions', [
            'complete' => $complete,
            'allocatedLabel' => Decimal::format($allocated),
            'remainingLabel' => Decimal::format($budget->remaining($this->symposium)),
        ]);
    }
}
