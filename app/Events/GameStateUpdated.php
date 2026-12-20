<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class GameStateUpdated implements ShouldBroadcastNow
{
    public function __construct(
        public int $sessionId,
        public array $gameState
    ) {}

    public function broadcastOn(): array
    {
        return [
            new Channel('game-session.' . $this->sessionId)
        ];
    }

    public function broadcastAs(): string
    {
        return 'game.state.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'session_id' => $this->sessionId,
            'game_state' => $this->gameState
        ];
    }
}