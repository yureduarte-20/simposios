<?php

namespace App\Services\Results;

use App\Data\Results\WorkResult;
use App\Models\Criterion;
use App\Models\Symposium;
use App\Support\Decimal;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Style\Style;
use Rap2hpoutre\FastExcel\FastExcel;
use Rap2hpoutre\FastExcel\SheetCollection;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class SymposiumResultsExport
{
    public function __construct(private readonly SymposiumResults $results) {}

    public function sheets(Symposium $symposium): SheetCollection
    {
        $ranking = $this->results->ranking($symposium);
        $criteria = $symposium->criteria()->get();

        return new SheetCollection([
            'Trabalhos' => $this->buildWorksSheet($ranking),
            'Avaliações' => $this->buildEvaluationsSheet($ranking, $criteria),
        ]);
    }

    public function exportToFile(Symposium $symposium, string $path): string
    {
        return (new FastExcel($this->sheets($symposium)))
            ->headerStyle((new Style)->setFontBold())
            ->autoSizeColumns()
            ->escapeFormulas()
            ->export($path);
    }

    public function fileName(Symposium $symposium): string
    {
        $slug = Str::slug(trim($symposium->name.' '.$symposium->edition));

        return sprintf('resultados-%s.xlsx', $slug !== '' ? $slug : 'simposio-'.$symposium->id);
    }

    public function download(Symposium $symposium): BinaryFileResponse
    {
        $tempPath = sys_get_temp_dir().'/simposio-resultados-'.Str::uuid().'.xlsx';

        try {
            $this->exportToFile($symposium, $tempPath);
        } catch (Throwable $exception) {
            if (is_file($tempPath)) {
                @unlink($tempPath);
            }

            throw $exception;
        }

        return response()
            ->download($tempPath, $this->fileName($symposium), [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * @param  Collection<int, WorkResult>  $ranking
     * @return Collection<int, array<string, int|string>>
     */
    private function buildWorksSheet(Collection $ranking): Collection
    {
        $headers = [
            'Código',
            'Nome do Trabalho',
            'Autores',
            'Quantidade de Avaliações',
            'Nota Final',
        ];

        if ($ranking->isEmpty()) {
            return collect([array_fill_keys($headers, '')]);
        }

        return $ranking->map(function (WorkResult $result): array {
            $authors = $result->work->presenters
                ->pluck('name')
                ->map(fn (string $name): string => trim($name))
                ->filter()
                ->implode(', ');

            return [
                'Código' => $result->work->code ?? '',
                'Nome do Trabalho' => $result->work->title,
                'Autores' => $authors,
                'Quantidade de Avaliações' => $result->receivedCount,
                'Nota Final' => $result->finalScore !== null ? Decimal::format($result->finalScore) : '',
            ];
        })->values();
    }

    /**
     * @param  Collection<int, WorkResult>  $ranking
     * @param  Collection<int, Criterion>  $criteria
     * @return Collection<int, array<string, string>>
     */
    private function buildEvaluationsSheet(Collection $ranking, Collection $criteria): Collection
    {
        $criterionColumns = $this->resolveCriterionColumns($criteria);
        $headers = array_merge(
            ['Código', 'Nome do Trabalho', 'Nome do Avaliador'],
            array_values($criterionColumns),
            ['Nota Final', 'Observações'],
        );

        $rows = collect();

        foreach ($ranking as $result) {
            foreach ($result->evaluations as $evaluation) {
                $scoresByCriterionId = collect($evaluation['scores'])
                    ->pluck('score', 'criterion_id');

                $row = [
                    'Código' => $result->work->code ?? '',
                    'Nome do Trabalho' => $result->work->title,
                    'Nome do Avaliador' => $evaluation['evaluator'],
                ];

                foreach ($criterionColumns as $criterionId => $header) {
                    $score = $scoresByCriterionId->get($criterionId);
                    $row[$header] = $score !== null ? Decimal::format($score) : '';
                }

                $row['Nota Final'] = Decimal::format($evaluation['total']);
                $row['Observações'] = trim((string) ($evaluation['comments'] ?? ''));

                $rows->push($row);
            }
        }

        if ($rows->isEmpty()) {
            return collect([array_fill_keys($headers, '')]);
        }

        return $rows->values();
    }

    /**
     * @param  Collection<int, Criterion>  $criteria
     * @return array<int, string>
     */
    private function resolveCriterionColumns(Collection $criteria): array
    {
        $usedHeaders = array_flip([
            'Código',
            'Nome do Trabalho',
            'Nome do Avaliador',
            'Nota Final',
            'Observações',
        ]);

        $columns = [];

        foreach ($criteria as $criterion) {
            $trimmed = trim($criterion->name);
            $baseName = $trimmed !== '' ? $trimmed : 'Critério '.$criterion->id;
            $header = $baseName;
            $suffix = 2;

            while (isset($usedHeaders[$header])) {
                $header = "{$baseName} ({$suffix})";
                $suffix++;
            }

            $usedHeaders[$header] = true;
            $columns[$criterion->id] = $header;
        }

        return $columns;
    }
}
