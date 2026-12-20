<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ConnectionTest implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public function broadcastOn(): array
    {
        return [
            new Channel('connection-test'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'connection.test';
    }

    public function broadcastWith(): array
    {
        return [
            'message' => 'Hello from Laravel!',
            'time' => now()->toDateTimeString(),
        ];
    }
}