<?php

namespace App\Livewire\Evaluator;

use App\Actions\Evaluations\SubmitEvaluation;
use App\Enums\SymposiumStatus;
use App\Models\Assignment;
use App\Models\Evaluation;
use App\Models\EvaluationScore;
use App\Models\Work;
use App\Support\Decimal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\Features\SupportRedirects\Redirector;

class EvaluationForm extends Component
{
    public Work $work;

    public array $scores = [];

    public string $comments = '';

    public function mount(Work $work): void
    {
        Gate::authorize('evaluation.view', $work);
        $this->work = $work;
        $this->loadExistingEvaluation();
    }

    public function save(SubmitEvaluation $submit): RedirectResponse|Redirector
    {
        $work = Work::query()->with('symposium')->whereKey($this->work->id)->firstOrFail();
        Gate::authorize('evaluation.submit', $work);
        $user = auth()->user();
        $assignment = Assignment::query()
            ->where('work_id', $work->id)
            ->where('evaluator_id', $user->id)
            ->firstOrFail();

        $this->validate([
            'comments' => ['nullable', 'string', 'max:10000'],
        ], [
            'comments.max' => 'As observações devem ter no máximo 10.000 caracteres.',
        ]);

        $evaluation = $submit->handle($assignment, $this->scores, $this->comments);

        $this->scores = $evaluation->scores
            ->mapWithKeys(fn (EvaluationScore $score): array => [$score->criterion_id => Decimal::format($score->score)])
            ->all();
        $this->comments = $evaluation->comments ?? '';

        return redirect()->route('evaluator.works.index')
            ->with('success', 'Avaliação registrada com sucesso! Nota: '.Decimal::format($evaluation->total_score).' / 10,00');
    }

    public function render(): View
    {
        $work = Work::query()
            ->with(['symposium.criteria', 'presenters', 'mainPresenter'])
            ->findOrFail($this->work->id);
        Gate::authorize('evaluation.view', $work);
        $assignment = Assignment::query()
            ->where('work_id', $work->id)
            ->where('evaluator_id', auth()->id())
            ->with(['evaluation.scores.criterion'])
            ->first();
        $evaluation = $assignment?->evaluation;

        if ($evaluation !== null && $this->scores === []) {
            $this->scores = $evaluation->scores
                ->mapWithKeys(fn (EvaluationScore $score): array => [$score->criterion_id => Decimal::format($score->score)])
                ->all();
            $this->comments = $evaluation->comments ?? '';
        }

        return view('livewire.evaluator.evaluation-form', [
            'work' => $work,
            'evaluation' => $evaluation,
            'absent' => $work->isAbsent(),
            'readOnly' => $work->symposium->status === SymposiumStatus::Closed,
            'draft' => $work->symposium->status === SymposiumStatus::Draft,
            'totalCents' => $this->totalCents(),
        ]);
    }

    private function loadExistingEvaluation(): void
    {
        $evaluation = Evaluation::query()
            ->whereHas('assignment', fn ($query) => $query
                ->where('work_id', $this->work->id)
                ->where('evaluator_id', auth()->id()))
            ->with('scores')
            ->first();

        if ($evaluation === null) {
            return;
        }

        $this->scores = $evaluation->scores
            ->mapWithKeys(fn (EvaluationScore $score): array => [$score->criterion_id => Decimal::format($score->score)])
            ->all();
        $this->comments = $evaluation->comments ?? '';
    }

    private function totalCents(): int
    {
        $cents = 0;
        foreach ($this->scores as $score) {
            $normalized = str_replace(',', '.', trim((string) $score));
            if (preg_match('/^\d+(?:\.\d{1,2})?$/', $normalized) !== 1) {
                continue;
            }
            [$whole, $fraction] = array_pad(explode('.', $normalized, 2), 2, '0');
            $cents += ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
        }

        return $cents;
    }
}
