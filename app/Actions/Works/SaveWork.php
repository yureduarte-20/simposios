<?php

namespace App\Actions\Works;

use App\Models\Symposium;
use App\Models\Work;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveWork
{
    /**
     * @param  array<int, array{name: string, email?: ?string, institution?: ?string, is_main: bool}>  $presenters
     * @param  array{code?: ?string, title: string, thematic_area?: ?string}  $attributes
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

            $work ??= new Work;
            $work->fill([
                'code' => trim((string) ($attributes['code'] ?? '')) ?: null,
                'title' => trim($attributes['title']),
                'thematic_area' => trim((string) ($attributes['thematic_area'] ?? '')) ?: null,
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
