<?php

namespace App\Exceptions;

use RuntimeException;

class InvalidStatusTransitionException extends RuntimeException
{
    public static function notAllowed(): self
    {
        return new self('Transição de status não permitida.');
    }

    public static function criteriaIncomplete(string $allocated): self
    {
        return new self("Os critérios precisam somar exatamente 10,00 para ativar o simpósio. Soma atual: {$allocated}.");
    }
}
