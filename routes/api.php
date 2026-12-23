<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\GameController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public routes
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

// Public
Route::prefix('games')->group(function () {
    Route::get('/list', [GameController::class, 'getAll']);
});

Route::get('/leader-board', [GameController::class, 'getLeaderBoard']);

// Protected routes
Route::middleware('auth:api')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    Route::prefix('games')->group(function () {
        Route::prefix('tic-tac-toe')->group(function () {
            Route::post('/start', [GameController::class, 'startNewTicTacToe']);
            Route::post('/make-move', [GameController::class, 'ticTacToeMakeMove']);
        });
        Route::prefix('rock-paper-scissors')->group(function () {
            Route::post('/start', [GameController::class, 'startNewRockPaperScissors']);
            Route::post('/make-move', [GameController::class, 'rockPaperScissorsMakeMove']);
        });
    });
});