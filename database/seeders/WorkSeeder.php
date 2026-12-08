<?php

namespace Database\Seeders;

use App\Models\Criterion;
use App\Models\Symposium;
use App\Models\ThematicArea;
use Carbon\Carbon;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Rap2hpoutre\FastExcel\FastExcel;
use Illuminate\Database\Seeder;

class WorkSeeder extends Seeder
{
    private string $path;
    public function __construct()
    {
        $this->path = storage_path('SICABAM TRABALHOS.xlsx');

    }
    private function convertRow(array $row)
    {
        return [
            'uuid' => Str::uuid7()->toString(),
            'title' => $row['Título do trabalho'],
            'code' => $row['numero'],
            'presenters' => str($row['Autores'])->explode(',')->map(fn($item, $index) => [

                'name' => trim($item),
                'email' => null,
                'institution' => null,
                'is_main' => $index == 0,
            ]),
            'thematic_area' => $row['Área temática'] ?? null,
            'location' => $row['Local'] ?? null,
            'schedule' => $row['Data'] ?? null,
        ];
    }

    private function getSymposion()
    {
        return Symposium::create([
            'name' => 'SICABAM',
            'edition' => 'IX',
            'start_date' => Carbon::parse('2026-12-09'),
            'end_date' => Carbon::parse('2026-12-11'),
            'description' => 'O I Simpósio de Ciências Agrárias do Baixo Amazonas, promovido pela Universidade Federal do Oeste do Pará no Campus Universitário de Monte Alegre, visa integrar estudantes, pesquisadores, docentes, técnicos e produtores rurais para promover a disseminação do conhecimento científico, tecnológico e dos saberes tradicionais aplicados às Ciências Agrárias na Amazônia. O evento contará com palestras, oficinas, mesas-redondas e apresentações científicas, buscando fortalecer a inovação, a sustentabilidade e a colaboração acadêmica no contexto do desenvolvimento regional do Baixo Amazonas.',
        ]);
    }

    private function seedCriteria(Symposium $symposium): void
    {
        $criteria = [
            [
                'name' => 'Relevância, originalidade e qualidade técnico-científica do trabalho',
                'max_score' => '2.00',
            ],
            [
                'name' => 'Objetivos claros e em acordo com o contexto do trabalho apresentado',
                'max_score' => '1.00',
            ],
            [
                'name' => 'Domínio do conteúdo',
                'max_score' => '1.00',
            ],
            [
                'name' => 'Desenvoltura na apresentação e aplicação de recursos visuais que dinamizem a exposição',
                'max_score' => '2.00',
            ],
            [
                'name' => 'Delineamento metodológico adequado para responder os objetivos',
                'max_score' => '2.00',
            ],
            [
                'name' => 'Interpretação consistente com os resultados e clareza na aplicação destes',
                'max_score' => '2.00',
            ],
        ];

        foreach ($criteria as $index => $criterion) {
            Criterion::create([
                'symposium_id' => $symposium->id,
                'name' => $criterion['name'],
                'description' => null,
                'max_score' => $criterion['max_score'],
                'display_order' => $index + 1,
            ]);
        }
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (!file_exists($this->path)) {
            $this->command->error("File not found at {$this->path}");
            return;
        }
        $collections = (new FastExcel())->import($this->path);

        $symposium = $this->getSymposion();
        $this->seedCriteria($symposium);
        foreach ($collections as $workRow) {

            $row = $this->convertRow($workRow);
            if ($row['thematic_area']) {
                $thematicAreaName = trim(preg_replace('/\s+/u', ' ', $row['thematic_area']) ?? '');
                $normalizedThematicAreaName = Str::lower($thematicAreaName);

                $thematicArea = ThematicArea::firstOrCreate([
                    'symposium_id' => $symposium->id,
                    'normalized_name' => $normalizedThematicAreaName,
                ], ['name' => $thematicAreaName]);

                $row['thematic_area_id'] = $thematicArea->id;
            } else {
                $row['thematic_area_id'] = null;
            }

            unset($row['thematic_area']);
            $work = $symposium->works()->create(
                collect($row)->except(['presenters'])->toArray()
            );
            $work->presenters()->createMany(collect($row)->get('presenters'));
        }


    }
}
