<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_sessions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('short_code', 12)->unique();      // printed as the "order no."
            $table->foreignId('player_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pizza_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('status', ['registered', 'started', 'finished', 'baked'])->default('registered');
            $table->timestamp('started_at', 3)->nullable();   // ms precision for anti-cheat timing
            $table->timestamp('finished_at', 3)->nullable();
            $table->unsignedInteger('score')->default(0);
            $table->unsignedInteger('correct_count')->default(0);
            $table->unsignedInteger('wrong_count')->default(0);
            $table->unsignedInteger('missed_count')->default(0);
            $table->unsignedInteger('best_combo')->default(0);
            $table->decimal('accuracy', 5, 2)->default(0);
            $table->boolean('bonus_awarded')->default(false);
            $table->json('events')->nullable();               // [{t, ingredient_id, result}]
            $table->json('pizza_layout')->nullable();         // [{ingredient_id, x, y, rot, scale}]
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();

            // Leaderboard: finished games ordered by score, filtered by date.
            $table->index(['status', 'finished_at', 'score']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_sessions');
    }
};
