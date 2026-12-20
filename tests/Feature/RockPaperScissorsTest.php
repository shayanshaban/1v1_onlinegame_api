<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\GameSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RockPaperScissorsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_and_matches_players_in_a_waiting_session(): void
    {
        $template = $this->gameState();
        $game = $this->createGame($template);
        $playerOne = $this->createUser();
        $playerTwo = $this->createUser();

        $created = $this->actingAs($playerOne, 'api')
            ->postJson('/api/games/rock-paper-scissors/start');

        $created->assertCreated()
            ->assertJsonPath('matched', false)
            ->assertJsonPath('session.fk_game', $game->id)
            ->assertJsonPath('session.game_state', $template)
            ->assertJsonPath('player.player_number', 1);

        $sessionId = $created->json('session.id');
        $joined = $this->actingAs($playerTwo, 'api')
            ->postJson('/api/games/rock-paper-scissors/start');

        $joined->assertOk()
            ->assertJsonPath('matched', true)
            ->assertJsonPath('session.id', $sessionId)
            ->assertJsonPath('session.game_state.status', 'playing')
            ->assertJsonPath('player.player_number', 2);

        $this->assertDatabaseCount('game_sessions', 1);
        $this->assertDatabaseCount('game_session_details', 2);
        $this->assertNotNull($joined->json('session.started_at'));
    }

    public function test_it_resolves_choices_and_records_the_round_winner(): void
    {
        [$session, $playerOne, $playerTwo] = $this->createPlayingSession();

        $firstChoice = $this->actingAs($playerOne, 'api')
            ->postJson('/api/games/rock-paper-scissors/make-move', [
                'session_id' => $session->id,
                'choice' => 'rock',
            ]);

        $firstChoice->assertOk()
            ->assertJsonPath('game_state.choices.player_1', 'rock')
            ->assertJsonPath('game_state.choices.player_2', null)
            ->assertJsonPath('game_state.status', 'playing');

        $secondChoice = $this->actingAs($playerTwo, 'api')
            ->postJson('/api/games/rock-paper-scissors/make-move', [
                'session_id' => $session->id,
                'choice' => 'scissors',
            ]);

        $secondChoice->assertOk()
            ->assertJsonPath('game_state.winner', 'player_1')
            ->assertJsonPath('game_state.scores.player_1', 1)
            ->assertJsonPath('game_state.scores.player_2', 0)
            ->assertJsonPath('game_state.status', 'finished');

        $this->assertNotNull($session->fresh()->ended_at);
    }

    public function test_equal_choices_finish_as_a_draw_without_changing_scores(): void
    {
        [$session, $playerOne, $playerTwo] = $this->createPlayingSession();

        $this->actingAs($playerOne, 'api')->postJson('/api/games/rock-paper-scissors/make-move', [
            'session_id' => $session->id,
            'choice' => 'paper',
        ])->assertOk();

        $response = $this->actingAs($playerTwo, 'api')->postJson('/api/games/rock-paper-scissors/make-move', [
            'session_id' => $session->id,
            'choice' => 'paper',
        ]);

        $response->assertOk()
            ->assertJsonPath('game_state.winner', null)
            ->assertJsonPath('game_state.scores.player_1', 0)
            ->assertJsonPath('game_state.scores.player_2', 0)
            ->assertJsonPath('game_state.status', 'finished');
    }

    public function test_it_rejects_invalid_duplicate_and_nonparticipant_choices(): void
    {
        [$session, $playerOne, $playerTwo] = $this->createPlayingSession();
        $outsider = $this->createUser();

        $this->actingAs($playerOne, 'api')->postJson('/api/games/rock-paper-scissors/make-move', [
            'session_id' => $session->id,
            'choice' => 'lizard',
        ])->assertUnprocessable();

        $this->actingAs($outsider, 'api')->postJson('/api/games/rock-paper-scissors/make-move', [
            'session_id' => $session->id,
            'choice' => 'rock',
        ])->assertForbidden();

        $this->actingAs($playerOne, 'api')->postJson('/api/games/rock-paper-scissors/make-move', [
            'session_id' => $session->id,
            'choice' => 'rock',
        ])->assertOk();

        $this->actingAs($playerOne, 'api')->postJson('/api/games/rock-paper-scissors/make-move', [
            'session_id' => $session->id,
            'choice' => 'paper',
        ])->assertStatus(409);

        $this->assertSame('rock', $session->fresh()->game_state['choices']['player_1']);
        $this->assertSame('playing', $session->fresh()->game_state['status']);
        $this->assertSame($playerTwo->id, $session->details()->where('player_number', 2)->value('fk_user'));
    }

    private function createPlayingSession(): array
    {
        $game = $this->createGame($this->gameState());
        $playerOne = $this->createUser();
        $playerTwo = $this->createUser();
        $session = GameSession::query()->create([
            'fk_game' => $game->id,
            'game_state' => array_merge($this->gameState(), ['status' => 'playing']),
            'started_at' => now(),
        ]);

        $session->details()->create(['fk_user' => $playerOne->id, 'player_number' => 1]);
        $session->details()->create(['fk_user' => $playerTwo->id, 'player_number' => 2]);

        return [$session, $playerOne, $playerTwo];
    }

    private function createGame(array $template): Game
    {
        return Game::forceCreate([
            'type' => 3,
            'is_active' => true,
            'game_config_template' => $template,
            'player_count' => 2,
            'name' => 'Rock Paper Scissors',
            'href' => 'rock_paper_scissors',
        ]);
    }

    private function gameState(): array
    {
        return [
            'round' => 1,
            'choices' => [
                'player_1' => null,
                'player_2' => null,
            ],
            'scores' => [
                'player_1' => 0,
                'player_2' => 0,
            ],
            'winner' => null,
            'status' => 'waiting',
        ];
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
