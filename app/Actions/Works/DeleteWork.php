<?php

namespace App\Actions\Works;

use App\Models\Symposium;
use App\Models\Work;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteWork
{
    public function handle(Work $work): void
    {
        DB::transaction(function () use ($work): void {
            $workRecord = Work::query()->findOrFail($work->id);
            $symposium = Symposium::query()->lockForUpdate()->findOrFail($workRecord->symposium_id);
            $locked = Work::query()->lockForUpdate()->findOrFail($workRecord->id);
            if ($symposium->status->isReadOnly()) {
                throw ValidationException::withMessages(['form' => 'Simpósios encerrados não permitem alterações nos trabalhos.']);
            }

            if ($locked->assignments()->whereHas('evaluation')->exists()) {
                throw ValidationException::withMessages(['form' => 'Este trabalho já possui avaliações registradas e não pode ser removido.']);
            }

            $locked->delete();
        });
    }
}
