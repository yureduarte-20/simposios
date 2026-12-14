<?php

namespace App\Http\Controllers\Evaluator;

use App\Actions\Assignments\SelfAssignEvaluator;
use App\Actions\Works\ChangeWorkStatus;
use App\Http\Controllers\Controller;
use App\Models\Work;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EvaluationController extends Controller
{
    public function show(Work $work): View
    {
        $work->load(['symposium.criteria', 'presenters', 'mainPresenter']);

        if (Gate::allows('evaluation.view', $work)) {
            return view('evaluator.evaluations.show', [
                'work' => $work,
                'requiresSelfAssignment' => false,
                'workAbsent' => $work->isAbsent(),
            ]);
        }

        if ($work->isAbsent() && Gate::allows('evaluation.mark-absent', $work)) {
            return view('evaluator.evaluations.show', [
                'work' => $work,
                'requiresSelfAssignment' => false,
                'workAbsent' => true,
            ]);
        }

        if (Gate::allows('evaluation.self-assign', $work)) {
            return view('evaluator.evaluations.show', [
                'work' => $work,
                'requiresSelfAssignment' => true,
                'hasReachedMaxEvalutation' => $work->hasReachedMaxEvaluations(),
                'workAbsent' => false,
            ]);
        }

        Gate::authorize('evaluation.view', $work);

        return view('evaluator.evaluations.show', [
            'work' => $work,
            'requiresSelfAssignment' => false,
            'workAbsent' => false,
        ]);
    }

    public function selfAssign(Work $work, SelfAssignEvaluator $selfAssign): RedirectResponse
    {
        Gate::authorize('evaluation.self-assign', $work);
        $selfAssign->handle($work, auth()->user());

        return redirect()->route('evaluation.show', $work);
    }

    public function markAbsent(Work $work, ChangeWorkStatus $changeStatus): RedirectResponse
    {
        Gate::authorize('evaluation.mark-absent', $work);
        $changeStatus->markAbsent($work, auth()->user());

        return redirect()
            ->route('evaluation.show', $work)
            ->with('success', 'Trabalho declarado como ausente.');
    }
}
