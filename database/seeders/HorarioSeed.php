<?php

namespace Database\Seeders;

use App\Models\Symposium;
use App\Models\Work;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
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
        $collections = (new FastExcel())->import($this->path);
        $sim = Symposium::first();
        foreach ($collections as $row) {
            $code = $row['numero'];
            $date = Carbon::parse($row['Data'])->format('Y-m-d');
            $time = $row['Horário'] instanceof DateTimeInterface
                ? $row['Horário']->format('H:i:s')
                : trim((string) ($row['Horário'] ?? ''));

            $newDate = trim("{$date} {$time}");
            Work::where('code', $code)->where('symposium_id', $sim->id)->update([
               'schedule' => $newDate,
            ]);
        }
    }
}
