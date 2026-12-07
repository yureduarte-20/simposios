<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Symposium;
use Illuminate\View\View;

class AssignmentController extends Controller
{
    public function index(Symposium $symposium): View
    {
        return view('admin.assignments.index', compact('symposium'));
    }
}
