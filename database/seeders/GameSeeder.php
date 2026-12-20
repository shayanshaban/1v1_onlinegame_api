<?php

namespace Database\Seeders;

use App\Models\Game;
use Illuminate\Database\Seeder;

class GameSeeder extends Seeder
{
    public function run(): void
    {
        $games = [
            [
                'type' => 1,
                'name' => 'Tic Tac Toe',
                'description' => 'A classic two-player game played on a 3x3 grid. The first player to align three symbols wins.',
                'image' => 'games/tic_tac_toe.png',
                'player_count' => 2,
                'is_active' => true,
                'href' => 'tic_tac_toe',
                'game_config_template' => [
                    'board' => [
                        [null, null, null],
                        [null, null, null],
                        [null, null, null],
                    ],
                    'current_turn' => 'X',
                    'winner' => null,
                    'status' => 'waiting',
                ],
            ],
            [
                'type' => 2,
                'name' => 'Connect Four',
                'description' => 'A two-player connection game where players drop discs into a grid. The first player to connect four discs wins.',
                'image' => 'games/connect_four.png',
                'player_count' => 2,
                'is_active' => true,
                'href' => 'connect_four',
                'game_config_template' => [
                    'board' => array_fill(
                        0,
                        6,
                        array_fill(0, 7, null)
                    ),
                    'current_turn' => 'R',
                    'winner' => null,
                    'status' => 'waiting',
                ],
            ],
            [
                'type' => 3,
                'name' => 'Rock Paper Scissors',
                'description' => 'A classic two-player hand game where rock beats scissors, scissors beats paper, and paper beats rock.',
                'image' => 'games/rock_paper_scissors.png',
                'player_count' => 2,
                'is_active' => true,
                'href' => 'rock_paper_scissors',
                'game_config_template' => [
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
                ],
            ],
        ];

        foreach ($games as $game) {
            Game::updateOrCreate(
                ['type' => $game['type']],
                $game
            );
        }
    }
}
