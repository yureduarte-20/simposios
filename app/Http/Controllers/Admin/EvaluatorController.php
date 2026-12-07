<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\View\View;

class EvaluatorController extends Controller
{
    public function index(): View
    {
        return view('admin.evaluators.index');
    }

    public function create(): View
    {
        return view('admin.evaluators.create');
    }

    public function edit(int $evaluator): View
    {
        $user = User::query()->evaluators()->findOrFail($evaluator);

        return view('admin.evaluators.edit', ['evaluator' => $user]);
    }
}
