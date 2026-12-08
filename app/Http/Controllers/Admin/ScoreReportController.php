<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Symposium;
use Illuminate\View\View;

class ScoreReportController extends Controller
{
    public function show(Symposium $symposium): View
    {
        return view('admin.reports.score-report', compact('symposium'));
    }
}
