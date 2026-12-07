<?php

namespace App\Enums;

enum SymposiumStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho',
            self::Active => 'Ativo',
            self::Closed => 'Encerrado',
        };
    }

    public function acceptsEvaluations(): bool
    {
        return $this === self::Active;
    }

    public function isReadOnly(): bool
    {
        return $this === self::Closed;
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Active => 'success',
            self::Closed => 'brand',
        };
    }
}
