<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exercise_aliases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('source_exercise_id')->constrained('exercises')->restrictOnDelete();
            $table->foreignId('target_exercise_id')->constrained('exercises')->restrictOnDelete();
            $table->timestamps();

            // One target per source: the logged lift points at exactly one lift it counts toward.
            $table->unique(['user_id', 'source_exercise_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exercise_aliases');
    }
};
