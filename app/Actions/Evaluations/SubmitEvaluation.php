<?php

namespace App\Actions\Evaluations;

use App\Enums\SymposiumStatus;
use App\Exceptions\EvaluationNotAllowedException;
use App\Models\Assignment;
use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\EvaluationScore;
use App\Models\Work;
use App\Support\Decimal;
use Brick\Math\BigDecimal;
use Brick\Math\Exception\MathException;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitEvaluation
{
    /**
     * @param  array<int|string, BigDecimal|string|int|null>  $scores
     */
    public function handle(Assignment $assignment, array $scores, ?string $comments = null): Evaluation
    {
        $work = $assignment->work()->with('symposium')->firstOrFail();
        $symposium = $work->symposium;

        if (! $symposium->status->acceptsEvaluations()) {
            throw $symposium->status === SymposiumStatus::Draft
                ? EvaluationNotAllowedException::symposiumDraft()
                : EvaluationNotAllowedException::symposiumClosed();
        }

        if ($work->isAbsent()) {
            throw EvaluationNotAllowedException::workAbsent();
        }

        $criteria = $symposium->criteria()->get()->keyBy('id');

        if ($criteria->isEmpty()) {
            throw ValidationException::withMessages([
                'scores' => 'Este trabalho não possui critérios configurados.',
            ]);
        }
        if($this->hasReachedMaxEvaluations($assignment->work)){
            throw ValidationException::withMessages([
                'scores' => 'Este trabalho já atingiu o número máximo de avaliações',
            ]);
        }

        $errors = [];

        foreach (array_keys($scores) as $criterionId) {
            if (! $criteria->has((int) $criterionId)) {
                $errors["scores.{$criterionId}"] = 'Critério inválido para este trabalho.';
            }
        }

        /** @var array<int, BigDecimal> $parsedScores */
        $parsedScores = [];

        /** @var Criterion $criterion */
        foreach ($criteria as $criterion) {
            $raw = $scores[$criterion->id] ?? $scores[(string) $criterion->id] ?? null;

            if ($raw === null || (is_string($raw) && trim($raw) === '')) {
                $errors["scores.{$criterion->id}"] = "Informe a nota de {$criterion->name}.";

                continue;
            }

            $parsed = $this->parseScore($raw);

            if ($parsed === null || $parsed->isGreaterThan($criterion->max_score)) {
                $maxFormatted = Decimal::format($criterion->max_score);
                $errors["scores.{$criterion->id}"] = "A nota de {$criterion->name} deve estar entre 0,00 e {$maxFormatted}.";

                continue;
            }

            $parsedScores[$criterion->id] = $parsed;
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $total = Decimal::sum($parsedScores);

        if ($total->isGreaterThan(Decimal::maxScore())) {
            throw ValidationException::withMessages([
                'scores' => 'A soma das notas não pode ultrapassar 10,00.',
            ]);
        }

        $trimmedComments = $comments !== null ? trim($comments) : null;
        $normalizedComments = $trimmedComments === '' ? null : $trimmedComments;

        return DB::transaction(function () use ($assignment, $parsedScores, $total, $normalizedComments): Evaluation {
            $evaluation = Evaluation::query()->updateOrCreate(
                ['assignment_id' => $assignment->id],
                [
                    'total_score' => $total,
                    'comments' => $normalizedComments,
                ],
            );

            $now = now();
            $rows = [];

            foreach ($parsedScores as $criterionId => $score) {
                $rows[] = [
                    'evaluation_id' => $evaluation->id,
                    'criterion_id' => $criterionId,
                    'score' => $score->toString(),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            EvaluationScore::query()->upsert(
                $rows,
                ['evaluation_id', 'criterion_id'],
                ['score', 'updated_at'],
            );

            return $evaluation->load('scores');
        });
    }

    private function parseScore(mixed $value): ?BigDecimal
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
    public function hasReachedMaxEvaluations(Work $work):bool
    {
        $symposium = $work->symposium;
        if(is_null($symposium->max_evaluations_per_work)){
            return false;
        }
        return $work->evaluations()->count() >= $symposium->max_evaluations_per_work;
    }
}
