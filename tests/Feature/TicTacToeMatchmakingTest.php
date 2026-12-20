<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TicTacToeMatchmakingTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_waiting_session_with_the_game_template(): void
    {
        $template = [
            'board' => [
                [null, null, null],
                [null, null, null],
                [null, null, null],
            ],
            'current_turn' => 'X',
            'winner' => null,
            'status' => 'waiting',
        ];
        $game = $this->createTicTacToe($template);
        $user = $this->createUser();

        $response = $this->actingAs($user, 'api')
            ->postJson('/api/game/tic-tac-toe/start');

        $response->assertCreated()
            ->assertJsonPath('matched', false)
            ->assertJsonPath('session.fk_game', $game->id)
            ->assertJsonPath('session.game_state', $template)
            ->assertJsonPath('session.details.0.fk_user', $user->id)
            ->assertJsonPath('session.details.0.player_number', 1);

        $this->assertDatabaseCount('game_sessions', 1);
        $this->assertDatabaseCount('game_session_details', 1);
        $this->assertDatabaseHas('game_sessions', [
            'id' => $response->json('session.id'),
            'started_at' => null,
            'ended_at' => null,
        ]);

        $retry = $this->actingAs($user, 'api')
            ->postJson('/api/game/tic-tac-toe/start');

        $retry->assertOk()
            ->assertJsonPath('session.id', $response->json('session.id'))
            ->assertJsonPath('player.player_number', 1);
        $this->assertDatabaseCount('game_sessions', 1);
        $this->assertDatabaseCount('game_session_details', 1);
    }

    public function test_it_joins_a_waiting_session_and_starts_when_full(): void
    {
        $this->createTicTacToe([
            'board' => array_fill(0, 3, array_fill(0, 3, null)),
            'current_turn' => 'X',
            'winner' => null,
            'status' => 'waiting',
        ]);
        $firstPlayer = $this->createUser();
        $secondPlayer = $this->createUser();

        $created = $this->actingAs($firstPlayer, 'api')
            ->postJson('/api/game/tic-tac-toe/start');
        $created->assertCreated();
        $sessionId = $created->json('session.id');

        $joined = $this->actingAs($secondPlayer, 'api')
            ->postJson('/api/game/tic-tac-toe/start');

        $joined->assertOk()
            ->assertJsonPath('matched', true)
            ->assertJsonPath('session.id', $sessionId)
            ->assertJsonPath('session.game_state.status', 'playing')
            ->assertJsonPath('session.details.1.fk_user', $secondPlayer->id)
            ->assertJsonPath('session.details.1.player_number', 2);

        $this->assertDatabaseCount('game_sessions', 1);
        $this->assertDatabaseCount('game_session_details', 2);
        $this->assertNotNull($joined->json('session.started_at'));

        $retry = $this->actingAs($secondPlayer, 'api')
            ->postJson('/api/game/tic-tac-toe/start');

        $retry->assertOk()
            ->assertJsonPath('matched', true)
            ->assertJsonPath('session.id', $sessionId)
            ->assertJsonPath('player.player_number', 2);
        $this->assertDatabaseCount('game_sessions', 1);
        $this->assertDatabaseCount('game_session_details', 2);
    }

    private function createTicTacToe(array $template): Game
    {
        return Game::forceCreate([
            'type' => 1,
            'is_active' => true,
            'game_config_template' => $template,
            'player_count' => 2,
            'name' => 'Tic Tac Toe',
            'href' => 'tic_tac_toe',
        ]);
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
