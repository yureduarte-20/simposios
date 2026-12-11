<?php

namespace App\Exceptions;

use RuntimeException;

class EvaluationNotAllowedException extends RuntimeException
{
    public static function symposiumDraft(): self
    {
        return new self('Este simpósio ainda não foi aberto para avaliações.');
    }

    public static function symposiumClosed(): self
    {
        return new self('Este simpósio está encerrado e não aceita alterações.');
    }

    public static function workAbsent(): self
    {
        return new self('Este trabalho foi declarado como ausente e não aceita lançamento de notas.');
    }
}
