<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Profile extends Model
{
    use HasFactory;

    protected $fillable = [
        'username',
        'avatar',
        'total_games',
        'wins',
        'losses',
        'draws',
        'xp',
        'rank',
        'level',
        'played_time',
    ];

    protected $casts = [
        'total_games' => 'integer',
        'wins' => 'integer',
        'losses' => 'integer',
        'draws' => 'integer',
        'xp' => 'integer',
        'played_time' => 'integer',
    ];

    /**
     * Get the user that owns the profile.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Calculate win rate
     */
    public function getWinRateAttribute(): float
    {
        if ($this->total_games == 0) {
            return 0.0;
        }

        return round(($this->wins / $this->total_games) * 100, 2);
    }

    /**
     * Update stats after a match
     */
    public function updateAfterMatch(int $playerNumber, bool $isWin, bool $isDraw = false): void
    {
        $this->total_games++;

        if ($isDraw) {
            $this->draws++;
        } elseif ($playerNumber == 1 && $isWin) {
            $this->wins++;
        } elseif ($playerNumber == 2 && !$isWin) {
            $this->wins++;
        } else {
            $this->losses++;
        }

        // Calculate XP
        if ($isWin) {
            $this->xp += 10;
        } elseif ($isDraw) {
            $this->xp += 3;
        }

        // Update level based on XP
        $this->level = floor($this->xp / 100) + 1;

        // Calculate rank based on XP
        $this->calculateRank();

        $this->save();
    }

    /**
     * Calculate rank based on XP
     */
    protected function calculateRank(): void
    {
        $xp = $this->xp;

        if ($xp >= 5000) {
            $this->rank = 'Diamond';
        } elseif ($xp >= 3000) {
            $this->rank = 'Gold';
        } elseif ($xp >= 1500) {
            $this->rank = 'Silver';
        } elseif ($xp >= 500) {
            $this->rank = 'Bronze';
        } else {
            $this->rank = 'Unranked';
        }
    }
}