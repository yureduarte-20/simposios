<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('criteria', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('symposium_id')->constrained('symposia')->cascadeOnDelete();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->decimal('max_score', 4, 2);
            $table->unsignedSmallInteger('display_order')->default(1);
            $table->timestamps();

            $table->index(['symposium_id', 'display_order']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE criteria ADD CONSTRAINT criteria_max_score_check CHECK (max_score BETWEEN 0.01 AND 10.00)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('criteria');
    }
};
