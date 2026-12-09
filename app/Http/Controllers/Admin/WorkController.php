<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Symposium;
use App\Models\Work;
use App\Services\Results\SymposiumResults;
use App\Support\Decimal;
use Brick\Math\BigDecimal;
use Illuminate\View\View;

class WorkController extends Controller
{
    public function index(Symposium $symposium): View
    {
        return view('admin.works.index', compact('symposium'));
    }

    public function create(Symposium $symposium): View
    {
        abort_if($symposium->status->isReadOnly(), 403);

        return view('admin.works.create', compact('symposium'));
    }

    public function show(Symposium $symposium, Work $work, SymposiumResults $results): View
    {
        return view('admin.works.show', [
            'symposium' => $symposium,
            'work' => $work,
            'details' => $results->workDetails($symposium, $work),
            'formatScore' => fn (BigDecimal $score): string => Decimal::format($score),
        ]);
    }

    public function edit(Symposium $symposium, Work $work): View
    {
        return view('admin.works.edit', compact('symposium', 'work'));
    }
}
