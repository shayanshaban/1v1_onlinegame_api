<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('games', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('type'); // 1: Tic-Tac-Toe, 2: Rock Paper Scissors, 3: Connect Four
            $table->integer('max_players')->default(2);
            $table->boolean('is_public')->default(true);
            $table->boolean('is_active')->default(true);
            $table->json('settings')->nullable(); // Additional game settings
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();

            $table->index('type');
            $table->index('is_active');
            $table->index('is_public');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('games');
    }
};