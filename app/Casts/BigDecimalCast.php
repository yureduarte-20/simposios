<?php

namespace App\Casts;

use App\Support\Decimal;
use Brick\Math\BigDecimal;
use Brick\Math\Exception\MathException;
use Brick\Math\RoundingMode;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * @implements CastsAttributes<BigDecimal, BigDecimal|string|null>
 */
class BigDecimalCast implements CastsAttributes
{
    private readonly int $scale;

    public function __construct(int|string $scale = Decimal::SCALE)
    {
        $this->scale = (int) $scale;
    }

    public function get(Model $model, string $key, mixed $value, array $attributes): ?BigDecimal
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof BigDecimal) {
            return $this->scaleBigDecimal($value, $key);
        }

        if (is_string($value) || is_numeric($value)) {
            try {
                return BigDecimal::of((string) $value)->toScale($this->scale, RoundingMode::Unnecessary);
            } catch (MathException $exception) {
                throw new InvalidArgumentException(
                    "Valor inválido ao ler o atributo [{$key}] como BigDecimal.",
                    previous: $exception,
                );
            }
        }

        throw new InvalidArgumentException("Valor inválido ao ler o atributo [{$key}] como BigDecimal.");
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof BigDecimal) {
            return $this->scaleBigDecimal($value, $key)->toString();
        }

        if (is_string($value)) {
            return Decimal::parse($value, $this->scale)->toString();
        }

        throw new InvalidArgumentException("Valor inválido ao gravar o atributo [{$key}] como BigDecimal.");
    }

    private function scaleBigDecimal(BigDecimal $value, string $key): BigDecimal
    {
        try {
            return $value->toScale($this->scale, RoundingMode::Unnecessary);
        } catch (MathException $exception) {
            throw new InvalidArgumentException(
                "O atributo [{$key}] excede a escala máxima de {$this->scale} casas decimais.",
                previous: $exception,
            );
        }
    }
}
