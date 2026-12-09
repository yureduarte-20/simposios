<?php

use App\Actions\ThematicAreas\BackfillThematicAreas;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('thematic_areas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('symposium_id')->constrained('symposia')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('normalized_name', 150);
            $table->timestamps();
            $table->unique(['symposium_id', 'normalized_name']);
        });

        Schema::table('works', function (Blueprint $table): void {
            $table->foreignId('thematic_area_id')->nullable()->constrained('thematic_areas')->nullOnDelete();
        });

        Schema::table('works', function (Blueprint $table): void {
            $table->dropColumn('thematic_area');
        });
    }

    public function down(): void
    {
        Schema::table('works', function (Blueprint $table): void {
            $table->string('thematic_area', 150)->nullable();
        });

        Schema::table('works', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('thematic_area_id');
        });

        Schema::dropIfExists('thematic_areas');
    }
};
