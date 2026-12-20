<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GameSessionDetail extends Model
{
    protected $fillable = [
        'fk_user',
        'fk_gamesession',
        'player_number',
    ];

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'fk_user');
    }

    public function gameSession(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(GameSession::class, 'fk_gamesession');
    }
}
