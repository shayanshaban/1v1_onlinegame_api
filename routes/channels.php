<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\GameSessionDetail;

// Broadcast::channel('game-session.{sessionId}', function ($user, $sessionId) {
//     return true;
//     return GameSessionDetail::where('fk_gamesession', $sessionId)
//         ->where('fk_user', $user->id)
//         ->exists();


// });