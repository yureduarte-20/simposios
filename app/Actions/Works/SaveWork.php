<?php

namespace App\Actions\Works;

use App\Enums\WorkTypePresentation;
use App\Models\Symposium;
use App\Models\Work;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveWork
{
    /**
     * @param  array<int, array{name: string, email?: ?string, institution?: ?string, is_main: bool}>  $presenters
     * @param  array{code?: ?string, title: string, thematic_area_id?: ?int|string, location?: ?string, schedule?: ?string, type_presentation?: WorkTypePresentation|string|null}  $attributes
     */
    public function handle(Symposium $symposium, array $attributes, array $presenters, ?Work $work = null): Work
    {
        if ($presenters === [] || count(array_filter($presenters, fn (array $presenter): bool => (bool) ($presenter['is_main'] ?? false))) !== 1) {
            throw ValidationException::withMessages([
                'presenters' => 'Informe ao menos um apresentador e selecione exatamente um como principal.',
            ]);
        }

        return DB::transaction(function () use ($symposium, $attributes, $presenters, $work): Work {
            $lockedSymposium = Symposium::query()->lockForUpdate()->findOrFail($symposium->id);
            if ($work !== null && ! $lockedSymposium->works()->whereKey($work->id)->exists()) {
                abort(404);
            }
            if ($lockedSymposium->status->isReadOnly()) {
                throw ValidationException::withMessages(['form' => 'Simpósios encerrados não permitem alterações nos trabalhos.']);
            }

            $thematicAreaId = ($attributes['thematic_area_id'] ?? null) ?: null;
            if ($thematicAreaId !== null && ! $lockedSymposium->thematicAreas()->whereKey($thematicAreaId)->exists()) {
                throw ValidationException::withMessages(['thematic_area_id' => 'Selecione uma área temática deste simpósio.']);
            }

            $rawPresentationType = $attributes['type_presentation'] ?? null;
            if ($rawPresentationType instanceof WorkTypePresentation) {
                $presentationType = $rawPresentationType;
            } else {
                $normalizedPresentationType = trim((string) $rawPresentationType);
                if ($normalizedPresentationType === '') {
                    $presentationType = null;
                } else {
                    $presentationType = WorkTypePresentation::tryFrom($normalizedPresentationType);
                    if ($presentationType === null) {
                        throw ValidationException::withMessages([
                            'type_presentation' => 'Selecione uma modalidade de apresentação válida.',
                        ]);
                    }
                }
            }

            $work ??= new Work;
            $work->fill([
                'code' => trim((string) ($attributes['code'] ?? '')) ?: null,
                'title' => trim($attributes['title']),
                'thematic_area_id' => $thematicAreaId ?: null,
                'location' => trim((string) ($attributes['location'] ?? '')) ?: null,
                'schedule' => trim((string) ($attributes['schedule'] ?? '')) ?: null,
                'type_presentation' => $presentationType,
            ]);
            $lockedSymposium->works()->save($work);

            $work->presenters()->delete();
            foreach ($presenters as $presenter) {
                $work->presenters()->create([
                    'name' => trim($presenter['name']),
                    'email' => trim((string) ($presenter['email'] ?? '')) ?: null,
                    'institution' => trim((string) ($presenter['institution'] ?? '')) ?: null,
                    'is_main' => (bool) ($presenter['is_main'] ?? false),
                ]);
            }

            return $work->load('presenters');
        });
    }
}
