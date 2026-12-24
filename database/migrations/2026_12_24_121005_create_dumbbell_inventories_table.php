<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dumbbell_inventories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name')->default('Gym');
            $table->timestamps();

            $table->unique('user_id');
        });

        Schema::create('dumbbell_inventory_weights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dumbbell_inventory_id')->constrained('dumbbell_inventories')->cascadeOnDelete();
            $table->unsignedInteger('weight_g');
            $table->unsignedInteger('position');
            $table->timestamps();

            $table->unique(['dumbbell_inventory_id', 'weight_g']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dumbbell_inventory_weights');
        Schema::dropIfExists('dumbbell_inventories');
    }
};
