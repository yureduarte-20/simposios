<?php

namespace App\Actions\Works;

use App\Models\Criterion;
use App\Models\Presenter;
use App\Models\Symposium;
use App\Models\ThematicArea;
use App\Models\Work;
use Illuminate\Support\Facades\DB;

class TruncateSymposium
{
   public function handle()
   {
        $symposium = (new Symposium)->getTable();
        DB::statement("TRUNCATE TABLE {$symposium} CASCADE;");
   }
}
