<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $winnerExpression = match (DB::getDriverName()) {
            'sqlite' => "json_extract(game_sessions.game_state, '$.winner')",
            'mysql', 'mariadb' => "JSON_UNQUOTE(JSON_EXTRACT(game_sessions.game_state, '$.winner'))",
            'pgsql' => "game_sessions.game_state::jsonb ->> 'winner'",
            'sqlsrv' => "JSON_VALUE(game_sessions.game_state, '$.winner')",
            default => throw new RuntimeException('The leaderboard view is not supported by this database driver.'),
        };

        DB::statement(<<<SQL
            CREATE VIEW leaderboard_view AS
            SELECT
                users.username,
                COUNT(DISTINCT game_sessions.id) AS total_wins
            FROM game_sessions
            INNER JOIN games ON games.id = game_sessions.fk_game
            INNER JOIN game_session_details ON game_session_details.fk_gamesession = game_sessions.id
            INNER JOIN users ON users.id = game_session_details.fk_user
            WHERE game_sessions.ended_at IS NOT NULL
                AND (
                    (
                        games.type = 1
                        AND (
                            (game_session_details.player_number = 1 AND {$winnerExpression} = 'X')
                            OR (game_session_details.player_number = 2 AND {$winnerExpression} = 'O')
                        )
                    )
                    OR (
                        games.type = 3
                        AND (
                            (game_session_details.player_number = 1 AND {$winnerExpression} = 'player_1')
                            OR (game_session_details.player_number = 2 AND {$winnerExpression} = 'player_2')
                        )
                    )
                )
            GROUP BY users.id, users.username
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS leaderboard_view');
    }
};
