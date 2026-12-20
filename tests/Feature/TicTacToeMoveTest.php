<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\GameSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TicTacToeMoveTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_player_move_is_saved_and_turn_is_switched(): void
    {
        [$session, $playerOne] = $this->createPlayingSession();

        $response = $this->actingAs($playerOne, 'api')->postJson('/api/games/tic-tac-toe/make-move', [
            'session_id' => $session->id,
            'row' => 1,
            'column' => 2,
        ]);

        $response->assertOk()
            ->assertJsonPath('game_state.board.1.2', 'X')
            ->assertJsonPath('game_state.current_turn', 'O')
            ->assertJsonPath('game_state.status', 'playing');

        $this->assertDatabaseHas('game_sessions', [
            'id' => $session->id,
            'ended_at' => null,
        ]);
    }

    public function test_it_rejects_a_move_out_of_turn_without_changing_the_board(): void
    {
        [$session, , $playerTwo] = $this->createPlayingSession();

        $response = $this->actingAs($playerTwo, 'api')->postJson('/api/games/tic-tac-toe/make-move', [
            'session_id' => $session->id,
            'row' => 0,
            'column' => 0,
        ]);

        $response->assertStatus(409);
        $this->assertSame(null, $session->fresh()->game_state['board'][0][0]);
    }

    public function test_it_finishes_the_game_and_records_the_winner(): void
    {
        [$session, $playerOne, $playerTwo] = $this->createPlayingSession([
            ['X', 'X', null],
            ['O', 'O', null],
            [null, null, null],
        ], 'X');

        $response = $this->actingAs($playerOne, 'api')->postJson('/api/games/tic-tac-toe/make-move', [
            'session_id' => $session->id,
            'row' => 0,
            'column' => 2,
        ]);

        $response->assertOk()
            ->assertJsonPath('game_state.winner', 'X')
            ->assertJsonPath('game_state.status', 'finished');
        $this->assertNotNull($session->fresh()->ended_at);

        $this->actingAs($playerTwo, 'api')->postJson('/api/games/tic-tac-toe/make-move', [
            'session_id' => $session->id,
            'row' => 2,
            'column' => 2,
        ])->assertStatus(409);
    }

    public function test_it_finishes_a_draw_without_a_winner(): void
    {
        [$session, $playerOne] = $this->createPlayingSession([
            ['X', 'O', 'X'],
            ['X', 'O', 'O'],
            ['O', 'X', null],
        ], 'X');

        $response = $this->actingAs($playerOne, 'api')->postJson('/api/games/tic-tac-toe/make-move', [
            'session_id' => $session->id,
            'row' => 2,
            'column' => 2,
        ]);

        $response->assertOk()
            ->assertJsonPath('game_state.winner', null)
            ->assertJsonPath('game_state.status', 'finished');
        $this->assertNotNull($session->fresh()->ended_at);
    }

    public function test_a_nonparticipant_cannot_move_and_coordinates_are_bounded(): void
    {
        [$session] = $this->createPlayingSession();
        $outsider = $this->createUser();

        $this->actingAs($outsider, 'api')->postJson('/api/games/tic-tac-toe/make-move', [
            'session_id' => $session->id,
            'row' => 0,
            'column' => 0,
        ])->assertForbidden();

        $playerOne = $session->details()->where('player_number', 1)->firstOrFail()->user;
        $this->actingAs($playerOne, 'api')->postJson('/api/games/tic-tac-toe/make-move', [
            'session_id' => $session->id,
            'row' => 3,
            'column' => 0,
        ])->assertUnprocessable();
    }

    private function createPlayingSession(?array $board = null, string $currentTurn = 'X'): array
    {
        $game = Game::forceCreate([
            'type' => 1,
            'is_active' => true,
            'game_config_template' => [],
            'player_count' => 2,
            'name' => 'Tic Tac Toe',
            'href' => 'tic_tac_toe',
        ]);
        $playerOne = $this->createUser();
        $playerTwo = $this->createUser();
        $session = GameSession::query()->create([
            'fk_game' => $game->id,
            'game_state' => [
                'board' => $board ?? array_fill(0, 3, array_fill(0, 3, null)),
                'current_turn' => $currentTurn,
                'winner' => null,
                'status' => 'playing',
            ],
            'started_at' => now(),
        ]);

        $session->details()->create(['fk_user' => $playerOne->id, 'player_number' => 1]);
        $session->details()->create(['fk_user' => $playerTwo->id, 'player_number' => 2]);

        return [$session, $playerOne, $playerTwo];
    }

    private function createUser(): User
    {
        return User::forceCreate([
            'username' => 'player_'.Str::random(10),
            'email' => Str::uuid().'@example.test',
            'password' => 'password',
        ]);
    }
}