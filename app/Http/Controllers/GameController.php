<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Game;
use App\Models\GameSession;
use Illuminate\Support\Facades\DB;
use App\Events\GameStateUpdated;

class GameController extends Controller
{
    public function getAll(Request $request)
    {
        return Game::where("is_active",1)->get();
    }

    public function startNewTicTacToe(Request $request)
    {
        $user = $request->user();

        return DB::transaction(function () use ($user) {
            // Locking the game row serializes matchmaking requests for this game.
            $game = Game::query()
                ->where('type', 1)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (! $game) {
                return response()->json(['message' => 'Tic-Tac-Toe is unavailable.'], 404);
            }

            $gameState = $game->game_config_template;
            if (! is_array($gameState)) {
                return response()->json(['message' => 'Tic-Tac-Toe has no valid game configuration.'], 422);
            }

            $existingSession = GameSession::query()
                ->where('fk_game', $game->id)
                ->whereNull('ended_at')
                ->whereIn('game_state->status', ['waiting', 'playing'])
                ->whereHas('details', fn ($query) => $query->where('fk_user', $user->id))
                ->with('details')
                ->lockForUpdate()
                ->first();

            if ($existingSession) {
                $isPlaying = ($existingSession->game_state['status'] ?? null) === 'playing';

                return response()->json([
                    'message' => $isPlaying
                        ? 'You are already in an active Tic-Tac-Toe session.'
                        : 'You are already waiting for an opponent.',
                    'matched' => $isPlaying,
                    'session' => $existingSession,
                    'player' => $existingSession->details->firstWhere('fk_user', $user->id),
                ]);
            }

            $waitingSessions = GameSession::query()
                ->where('fk_game', $game->id)
                ->whereNull('ended_at')
                ->where('game_state->status', 'waiting')
                ->withCount('details')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($waitingSessions as $session) {
                $participants = $session->details()
                    ->orderBy('player_number')
                    ->lockForUpdate()
                    ->get();

                if ($participants->count() >= $game->player_count) {
                    continue;
                }

                $occupiedPlayerNumbers = $participants->pluck('player_number')->all();
                $playerNumber = null;

                for ($number = 1; $number <= $game->player_count; $number++) {
                    if (! in_array($number, $occupiedPlayerNumbers)) {
                        $playerNumber = $number;
                        break;
                    }
                }

                if ($playerNumber === null) {
                    continue;
                }

                $player = $session->details()->create([
                    'fk_user' => $user->id,
                    'player_number' => $playerNumber,
                ]);

                if ($participants->count() + 1 >= $game->player_count) {
                    $state = $session->game_state ?? [];
                    $state['status'] = 'playing';
                    $session->game_state = $state;
                    $session->started_at = now();
                    $session->save();
                }

                $session->load('details');
                broadcast(new GameStateUpdated(
                    $session->id,
                    $session->game_state
                ));
                return response()->json([
                    'message' => 'Joined an existing Tic-Tac-Toe session.',
                    'matched' => true,
                    'session' => $session,
                    'player' => $player,
                ]);
            }

            $session = GameSession::query()->create([
                'fk_game' => $game->id,
                'game_state' => $gameState,
            ]);

            $player = $session->details()->create([
                'fk_user' => $user->id,
                'player_number' => 1,
            ]);

            $session->load('details');

            return response()->json([
                'message' => 'Tic-Tac-Toe session created. Waiting for an opponent.',
                'matched' => false,
                'session' => $session,
                'player' => $player,
            ], 201);
        });
    }
    public function ticTacToeMakeMove(Request $request)
    {
        $validated = $request->validate([
            'session_id' => ['required', 'integer', 'exists:game_sessions,id'],
            'row' => ['required', 'integer', 'between:0,2'],
            'column' => ['required', 'integer', 'between:0,2'],
        ]);

        $user = $request->user();
        $session = DB::transaction(function () use ($validated, $user) {
            $session = GameSession::query()
                ->lockForUpdate()
                ->findOrFail($validated['session_id']);

            $player = $session->details()
                ->where('fk_user', $user->id)
                ->first();

            abort_unless($player, 403, 'You are not a player in this game.');

            $state = $session->game_state;
            abort_unless(is_array($state), 422, 'The game state is invalid.');

            $board = $state['board'] ?? null;
            $validBoard = is_array($board)
                && array_is_list($board)
                && count($board) === 3;

            if ($validBoard) {
                foreach ($board as $boardRow) {
                    if (! is_array($boardRow)
                        || ! array_is_list($boardRow)
                        || count($boardRow) !== 3) {
                        $validBoard = false;
                        break;
                    }

                    foreach ($boardRow as $cell) {
                        if (! in_array($cell, [null, 'X', 'O'], true)) {
                            $validBoard = false;
                            break 2;
                        }
                    }
                }
            }

            abort_unless($validBoard, 422, 'The game board is invalid.');
            abort_unless(($state['status'] ?? null) === 'playing', 409, 'This game is not in progress.');

            $symbol = match ((int) $player->player_number) {
                1 => 'X',
                2 => 'O',
                default => null,
            };

            abort_unless($symbol !== null, 403, 'Invalid player assignment.');
            abort_unless(($state['current_turn'] ?? null) === $symbol, 409, 'It is not your turn.');

            $row = $validated['row'];
            $column = $validated['column'];
            abort_unless($board[$row][$column] === null, 409, 'That cell is already occupied.');

            $board[$row][$column] = $symbol;
            $state['board'] = $board;

            $winningLines = [
                ...$board,
                [$board[0][0], $board[1][0], $board[2][0]],
                [$board[0][1], $board[1][1], $board[2][1]],
                [$board[0][2], $board[1][2], $board[2][2]],
                [$board[0][0], $board[1][1], $board[2][2]],
                [$board[0][2], $board[1][1], $board[2][0]],
            ];

            if (in_array([$symbol, $symbol, $symbol], $winningLines, true)) {
                $state['winner'] = $symbol;
                $state['status'] = 'finished';
                $session->ended_at = now();
            } elseif (! in_array(null, array_merge(...$board), true)) {
                $state['winner'] = null;
                $state['status'] = 'finished';
                $session->ended_at = now();
            } else {
                $state['current_turn'] = $symbol === 'X' ? 'O' : 'X';
            }

            $session->game_state = $state;
            $session->save();

            return $session;
        });

        broadcast(new GameStateUpdated($session->id, $session->game_state));

        return response()->json([
            'message' => 'Move accepted.',
            'session_id' => $session->id,
            'game_state' => $session->game_state,
        ]);
    }

}
