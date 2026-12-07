<?php

namespace App\Rules;

use App\Models\Symposium;
use App\Services\Criteria\CriteriaBudget;
use App\Support\Decimal;
use Brick\Math\BigDecimal;
use Brick\Math\Exception\MathException;
use Brick\Math\RoundingMode;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class WithinCriteriaBudget implements ValidationRule
{
    private readonly CriteriaBudget $budget;

    public function __construct(
        private readonly Symposium $symposium,
        private readonly ?int $ignoreCriterionId = null,
        ?CriteriaBudget $budget = null,
    ) {
        $this->budget = $budget ?? app(CriteriaBudget::class);
    }

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $maxScore = $this->parseValue($value);

        if ($maxScore === null) {
            $fail('Informe uma nota máxima válida com até 2 casas decimais.');

            return;
        }

        if ($maxScore->isLessThan(Decimal::parse('0.01'))) {
            $fail('A nota máxima do critério deve ser de pelo menos 0,01.');

            return;
        }

        if ($maxScore->isGreaterThan(Decimal::maxScore())) {
            $fail('A nota máxima do critério não pode ultrapassar 10,00.');

            return;
        }

        if (! $this->budget->canAllocate($this->symposium, $maxScore, $this->ignoreCriterionId)) {
            $available = Decimal::format(
                $this->budget->remaining($this->symposium, $this->ignoreCriterionId),
            );

            $fail("A soma dos critérios não pode ultrapassar 10,00. Saldo disponível: {$available}.");
        }
    }

    private function parseValue(mixed $value): ?BigDecimal
    {
        if ($value instanceof BigDecimal) {
            if ($value->isNegative()) {
                return null;
            }

            try {
                return $value->toScale(Decimal::SCALE, RoundingMode::Unnecessary);
            } catch (MathException) {
                return null;
            }
        }

        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $stringValue = (string) $value;

        if (! Decimal::isValid($stringValue)) {
            return null;
        }

        return Decimal::parse($stringValue);
    }
}
