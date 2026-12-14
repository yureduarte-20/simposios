<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('symposia', function (Blueprint $table) {
            $table->unsignedInteger('max_evaluations_per_work')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('symposia', function (Blueprint $table) {
            $table->dropColumn('max_evaluations_per_work');
        });
    }
};
