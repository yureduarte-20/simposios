<?php

namespace App\Actions\ThematicAreas;

use App\Models\Symposium;
use App\Models\ThematicArea;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateThematicArea
{
    public function handle(Symposium $symposium, string $name): ThematicArea
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
        $normalizedName = Str::lower($name);

        if ($name === '' || mb_strlen($name) > 150) {
            throw ValidationException::withMessages([
                'thematicAreaName' => 'Informe uma área temática com até 150 caracteres.',
            ]);
        }

        return DB::transaction(function () use ($symposium, $name, $normalizedName): ThematicArea {
            $lockedSymposium = Symposium::query()->lockForUpdate()->findOrFail($symposium->id);
            $existingArea = $lockedSymposium->thematicAreas()
                ->where('normalized_name', $normalizedName)
                ->first();

            if ($existingArea !== null) {
                throw ValidationException::withMessages([
                    'thematicAreaName' => 'Esta área temática já existe neste simpósio.',
                ]);
            }

            return $lockedSymposium->thematicAreas()->create([
                'name' => $name,
                'normalized_name' => $normalizedName,
            ]);
        });
    }
}
