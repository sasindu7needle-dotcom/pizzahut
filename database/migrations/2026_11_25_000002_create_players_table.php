<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('players', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('mobile', 20)->index();
            $table->string('email')->nullable();
            $table->string('age_group', 20)->nullable();
            $table->string('city', 100)->nullable();
            $table->boolean('consent_terms')->default(false);
            $table->boolean('consent_marketing')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('players');
    }
};
