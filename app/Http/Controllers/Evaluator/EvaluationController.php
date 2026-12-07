<?php

namespace App\Http\Controllers\Evaluator;

use App\Http\Controllers\Controller;
use App\Models\Work;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EvaluationController extends Controller
{
    public function show(Work $work): View
    {
        Gate::authorize('evaluation.view', $work);
        $work->load(['symposium.criteria', 'presenters', 'mainPresenter']);

        return view('evaluator.evaluations.show', compact('work'));
    }
}
