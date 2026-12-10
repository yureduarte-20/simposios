<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Symposium;
use Illuminate\View\View;

class SymposiumEvaluatorController extends Controller
{
    public function index(Symposium $symposium): View
    {
        return view('admin.symposia.evaluators', compact('symposium'));
    }
}
