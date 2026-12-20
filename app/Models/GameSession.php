<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GameSession extends Model
{
    protected $fillable = [
        'fk_game',
        'game_state',
        'started_at',
        'ended_at',
    ];

    protected function casts(): array
    {
        return [
            'game_state' => 'array',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function game(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Game::class, 'fk_game');
    }

    public function details(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(GameSessionDetail::class, 'fk_gamesession');
    }
}
