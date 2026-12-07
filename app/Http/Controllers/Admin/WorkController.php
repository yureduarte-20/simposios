<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Symposium;
use App\Models\Work;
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

    public function edit(Symposium $symposium, Work $work): View
    {
        return view('admin.works.edit', compact('symposium', 'work'));
    }
}
