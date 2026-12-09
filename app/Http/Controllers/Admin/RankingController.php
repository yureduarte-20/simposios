<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Symposium;
use App\Services\Results\SymposiumResultsExport;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RankingController extends Controller
{
    public function show(Symposium $symposium): View
    {
        return view('admin.ranking.show', compact('symposium'));
    }

    public function export(Symposium $symposium, SymposiumResultsExport $exporter): BinaryFileResponse
    {
        return $exporter->download($symposium);
    }
}
