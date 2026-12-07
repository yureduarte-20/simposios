<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Symposium;
use App\Services\QrCode\WorkQrCodeGenerator;
use Illuminate\View\View;

class QrCodePrintController extends Controller
{
    public function show(Symposium $symposium, WorkQrCodeGenerator $generator): View
    {
        $works = $symposium->works()
            ->with(['mainPresenter', 'presenters'])
            ->orderBy('code')
            ->orderBy('title')
            ->get()
            ->map(fn ($work) => [
                'work' => $work,
                'svg' => $generator->svg($work),
            ]);

        return view('admin.qrcodes.print', compact('symposium', 'works'));
    }
}
