<?php

namespace App\Services\QrCode;

use App\Models\Work;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class WorkQrCodeGenerator
{
    public function url(Work $work): string
    {
        return route('evaluation.show', $work, absolute: true);
    }

    public function svg(Work $work): string
    {
        return QrCode::format('svg')
            ->size(360)
            ->margin(4)
            ->errorCorrection('M')
            ->generate($this->url($work))
            ->toHtml();
    }
}
