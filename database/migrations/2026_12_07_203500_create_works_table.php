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
        Schema::create('works', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('symposium_id')->constrained('symposia')->cascadeOnDelete();
            $table->uuid('uuid')->unique();
            $table->string('code', 30)->nullable();
            $table->string('title', 500);
            $table->string('thematic_area', 150)->nullable();
            $table->string('location')->nullable();
            $table->dateTime('schedule', 100)->nullable();
            $table->timestamps();
            $table->unique(['symposium_id', 'code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('works');
    }
};
