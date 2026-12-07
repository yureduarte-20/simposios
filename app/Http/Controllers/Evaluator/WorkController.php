<?php

namespace App\Http\Controllers\Evaluator;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class WorkController extends Controller
{
    /**
     * Exibe a lista de trabalhos atribuídos ao avaliador.
     */
    public function index(): View
    {
        return view('evaluator.works.index');
    }
}
