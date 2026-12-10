<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $symposiumIds = DB::table('symposia')->pluck('id');
        $evaluatorIds = DB::table('users')
            ->join('model_has_roles', function ($join): void {
                $join->on('users.id', '=', 'model_has_roles.model_id')
                    ->where('model_has_roles.model_type', '=', User::class);
            })
            ->join('roles', 'model_has_roles.role_id', '=', 'roles.id')
            ->where('roles.name', '=', 'evaluator')
            ->where('roles.guard_name', '=', 'web')
            ->distinct()
            ->pluck('users.id');

        if ($symposiumIds->isEmpty() || $evaluatorIds->isEmpty()) {
            return;
        }

        $now = now();
        $rows = [];

        foreach ($symposiumIds as $symposiumId) {
            foreach ($evaluatorIds as $evaluatorId) {
                $rows[] = [
                    'symposium_id' => $symposiumId,
                    'user_id' => $evaluatorId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (count($rows) >= 500) {
                    DB::table('symposium_evaluator')->insertOrIgnore($rows);
                    $rows = [];
                }
            }
        }

        if ($rows !== []) {
            DB::table('symposium_evaluator')->insertOrIgnore($rows);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
