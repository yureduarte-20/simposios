<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Symposium;
use App\Models\Work;
use App\Services\QrCode\WorkQrCodeGenerator;
use Illuminate\Http\Response;
use Illuminate\View\View;

class WorkQrCodeController extends Controller
{
    public function show(Symposium $symposium, Work $work, WorkQrCodeGenerator $generator): View
    {
        abort_unless($work->symposium_id === $symposium->id, 404);
        $work->load(['symposium', 'presenters', 'mainPresenter']);

        return view('admin.works.qrcode', [
            'symposium' => $symposium,
            'work' => $work,
            'url' => $generator->url($work),
            'svg' => $generator->svg($work),
        ]);
    }

    public function download(Symposium $symposium, Work $work, WorkQrCodeGenerator $generator): Response
    {
        abort_unless($work->symposium_id === $symposium->id, 404);
        $filename = 'qrcode-'.($work->code ?: $work->id).'.svg';

        return response($generator->svg($work), 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
