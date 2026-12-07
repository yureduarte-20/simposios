<?php

namespace App\Support;

use Brick\Math\BigDecimal;
use Brick\Math\Exception\MathException;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

final class Decimal
{
    public const SCALE = 2;

    public const MAX_SCORE = '10.00';

    private function __construct() {}

    public static function zero(int $scale = self::SCALE): BigDecimal
    {
        return BigDecimal::zero()->toScale($scale, RoundingMode::Unnecessary);
    }

    public static function maxScore(): BigDecimal
    {
        return BigDecimal::of(self::MAX_SCORE);
    }

    public static function isValid(string $value, int $scale = self::SCALE): bool
    {
        if ($scale < 0) {
            return false;
        }

        $trimmed = trim($value);

        if ($scale === 0) {
            return preg_match('/^\d+$/', $trimmed) === 1;
        }

        return preg_match('/^\d+(?:[.,]\d{1,'.$scale.'})?$/', $trimmed) === 1;
    }

    public static function parse(string $value, int $scale = self::SCALE): BigDecimal
    {
        if (! self::isValid($value, $scale)) {
            throw new InvalidArgumentException("Valor decimal inválido: [{$value}].");
        }

        $normalized = str_replace(',', '.', trim($value));

        try {
            return BigDecimal::of($normalized)->toScale($scale, RoundingMode::Unnecessary);
        } catch (MathException $exception) {
            throw new InvalidArgumentException("Valor decimal inválido: [{$value}].", previous: $exception);
        }
    }

    /**
     * @param  iterable<BigDecimal|string>  $values
     */
    public static function sum(iterable $values, int $scale = self::SCALE): BigDecimal
    {
        $total = self::zero($scale);

        foreach ($values as $value) {
            $total = $total->plus(self::resolveItem($value, $scale));
        }

        return $total->toScale($scale, RoundingMode::Unnecessary);
    }

    /**
     * Calcula a média aritmética em BigDecimal com arredondamento half-up.
     *
     * @param  iterable<BigDecimal|string>  $values
     */
    public static function average(
        iterable $values,
        int $scale = self::SCALE,
        RoundingMode $roundingMode = RoundingMode::HalfUp,
    ): ?BigDecimal {
        $total = self::zero($scale);
        $count = 0;

        foreach ($values as $value) {
            $total = $total->plus(self::resolveItem($value, $scale));
            $count++;
        }

        if ($count === 0) {
            return null;
        }

        return $total->dividedBy($count, $scale, $roundingMode);
    }

    public static function format(
        BigDecimal $value,
        int $scale = self::SCALE,
        RoundingMode $roundingMode = RoundingMode::HalfUp,
    ): string {
        return str_replace('.', ',', $value->toScale($scale, $roundingMode)->toString());
    }

    private static function resolveItem(mixed $item, int $scale): BigDecimal
    {
        if ($item instanceof BigDecimal) {
            if ($item->isNegative()) {
                throw new InvalidArgumentException('O valor decimal não pode ser negativo.');
            }

            try {
                return $item->toScale($scale, RoundingMode::Unnecessary);
            } catch (MathException $exception) {
                throw new InvalidArgumentException(
                    "O valor [{$item}] excede a escala máxima de {$scale} casas decimais.",
                    previous: $exception,
                );
            }
        }

        if (is_string($item)) {
            return self::parse($item, $scale);
        }

        throw new InvalidArgumentException('Item inválido na coleção; esperado BigDecimal ou string.');
    }
}
