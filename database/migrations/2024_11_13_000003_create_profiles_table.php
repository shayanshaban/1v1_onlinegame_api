<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('username')->unique();
            $table->string('avatar')->nullable();
            $table->integer('total_games')->default(0);
            $table->integer('wins')->default(0);
            $table->integer('losses')->default(0);
            $table->integer('draws')->default(0);
            $table->integer('xp')->default(0);
            $table->string('rank')->default('Bronze');
            $table->integer('level')->default(1);
            $table->integer('played_time')->default(0); // in minutes
            $table->timestamps();

            $table->index('xp');
            $table->index('rank');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};