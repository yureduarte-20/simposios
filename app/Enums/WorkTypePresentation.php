<?php

namespace App\Enums;

enum WorkTypePresentation: string
{
    case ORAL_PRESENCIAL = 'Apresentação oral presencial';
    case ORAL_REMOTO = 'Apresentação oral remota';
    case BANNER = 'Banner';

    public function label(): string
    {
        return $this->value;
    }
}
