<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\GameSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class LeaderboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_usernames_ordered_by_the_number_of_wins(): void
    {
        $alice = $this->createUser('alice');
        $bob = $this->createUser('bob');
        $ticTacToe = $this->createGame(1, 'Tic Tac Toe');
        $rockPaperScissors = $this->createGame(3, 'Rock Paper Scissors');

        $this->createSession($ticTacToe, ['alice', 'bob'], 'X');
        $this->createSession($ticTacToe, ['alice', 'bob'], 'O');
        $this->createSession($rockPaperScissors, ['bob', 'alice'], 'player_2');
        $this->createSession($ticTacToe, ['alice', 'bob'], null);
        $this->createSession($ticTacToe, ['alice', 'bob'], 'X', false);

        $response = $this->getJson('/api/leader-board');

        $response->assertOk()->assertExactJson([
            ['username' => 'alice', 'total_wins' => 2],
            ['username' => 'bob', 'total_wins' => 1],
        ]);
    }

    private function createSession(Game $game, array $players, ?string $winner, bool $finished = true): void
    {
        $session = GameSession::query()->create([
            'fk_game' => $game->id,
            'game_state' => ['winner' => $winner],
            'ended_at' => $finished ? now() : null,
        ]);

        foreach ($players as $playerNumber => $username) {
            $session->details()->create([
                'fk_user' => User::query()->where('username', $username)->value('id'),
                'player_number' => $playerNumber + 1,
            ]);
        }
    }

    private function createGame(int $type, string $name): Game
    {
        return Game::forceCreate([
            'type' => $type,
            'is_active' => true,
            'game_config_template' => [],
            'player_count' => 2,
            'name' => $name,
            'href' => Str::slug($name),
        ]);
    }

    private function createUser(string $username): User
    {
        return User::forceCreate([
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => 'password',
        ]);
    }
}
