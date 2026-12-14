<?php

namespace Database\Seeders;

use App\Enums\WorkTypePresentation;
use App\Models\Symposium;
use App\Models\Work;
use Illuminate\Database\Seeder;
use Rap2hpoutre\FastExcel\FastExcel;

class HorarioSeed extends Seeder
{
    private string $path;

    public function __construct()
    {
        $this->path = storage_path('SICABAM TRABALHOS.xlsx');

    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $collections = (new FastExcel)->import($this->path);
        $sim = Symposium::first();
        foreach ($collections as $row) {
            $code = $row['numero'];
            $type_presentation = WorkTypePresentation::tryFrom(trim((string) ($row['Modalidade'] ?? '')))?->value;
            Work::where('code', $code)->where('symposium_id', $sim->id)->update([
                'type_presentation' => $type_presentation,
            ]);
        }
    }
}
