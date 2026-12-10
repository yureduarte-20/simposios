<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Symposium;
use Illuminate\View\View;

class SymposiumController extends Controller
{
    public function index(): View
    {
        return view('admin.symposia.index');
    }

    public function create(): View
    {
        return view('admin.symposia.create');
    }

    public function show(Symposium $symposium): View
    {
        $symposium->loadCount(['criteria', 'works', 'evaluators']);

        return view('admin.symposia.show', [
            'symposium' => $symposium,
        ]);
    }

    public function edit(Symposium $symposium): View
    {
        return view('admin.symposia.edit', [
            'symposium' => $symposium,
        ]);
    }
}
