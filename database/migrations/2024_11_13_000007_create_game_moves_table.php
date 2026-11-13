<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_moves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_match_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->integer('player_number')->nullable(); // 1 or 2
            $table->json('move_data')->nullable();
            $table->string('move_type')->nullable(); // 'move', 'choice', 'place'
            $table->integer('column')->nullable(); // For grid-based games
            $table->integer('row')->nullable(); // For grid-based games
            $table->boolean('is_valid')->default(true);
            $table->boolean('is_scored')->default(false);
            $table->string('reason')->nullable();
            $table->integer('turn')->default(1);
            $table->timestamp('created_at')->useCurrent();

            $table->index('game_match_id');
            $table->index('user_id');
            $table->index('turn');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_moves');
    }
};