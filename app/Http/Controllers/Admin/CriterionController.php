<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Symposium;
use Illuminate\View\View;

class CriterionController extends Controller
{
    public function index(Symposium $symposium): View
    {
        return view('admin.criteria.index', [
            'symposium' => $symposium,
        ]);
    }
}
