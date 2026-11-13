<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->onDelete('cascade');
            $table->foreignId('player1_id')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('player2_id')->nullable()->constrained('users')->onDelete('set null');
            $table->integer('player1_score')->default(0);
            $table->integer('player2_score')->default(0);
            $table->unsignedSmallInteger('winner_id')->nullable(); // 0: draw, 1: player1, 2: player2, null: in_progress
            $table->unsignedSmallInteger('result')->default(0); // 0: in_progress, 1: player1_win, 2: player2_win, 3: draw
            $table->json('move_history')->nullable details moves history
            $table->timestamps();

            $table->index('game_id');
            $table->index('winner_id');
            $table->index('result');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_matches');
    }
};