<?php

namespace App\Enums;

enum WorkStatus: string
{
    case Active = 'active';
    case Absent = 'absent';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Ativo',
            self::Absent => 'Ausente',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Absent => 'danger',
        };
    }

    public function isAbsent(): bool
    {
        return $this === self::Absent;
    }
}
