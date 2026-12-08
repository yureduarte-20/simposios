<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Symposium;
use Illuminate\View\View;

class RankingController extends Controller
{
    public function show(Symposium $symposium): View
    {
        return view('admin.ranking.show', compact('symposium'));
    }
}
