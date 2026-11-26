<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pizza_ingredient', function (Blueprint $table) {
            $table->foreignId('pizza_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('required_count')->default(3);

            $table->primary(['pizza_id', 'ingredient_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pizza_ingredient');
    }
};
