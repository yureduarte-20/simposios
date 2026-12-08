<?php

namespace App\Actions\ThematicAreas;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BackfillThematicAreas
{
    public function handle(): void
    {
        DB::table('works')
            ->whereNotNull('thematic_area')
            ->orderBy('id')
            ->chunkById(100, function ($works): void {
                foreach ($works as $work) {
                    $name = trim($work->thematic_area);
                    if ($name === '') {
                        continue;
                    }

                    $normalizedName = Str::lower(preg_replace('/\s+/u', ' ', $name));
                    $areaId = DB::table('thematic_areas')
                        ->where('symposium_id', $work->symposium_id)
                        ->where('normalized_name', $normalizedName)
                        ->value('id');

                    if ($areaId === null) {
                        $areaId = DB::table('thematic_areas')->insertGetId([
                            'symposium_id' => $work->symposium_id,
                            'name' => $name,
                            'normalized_name' => $normalizedName,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }

                    DB::table('works')->where('id', $work->id)->update(['thematic_area_id' => $areaId]);
                }
            });
    }
}
