<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Game;

class GameController extends Controller
{
    public function getAll(Request $request)
    {
        return Game::where("is_active",1)->get();
    }
}
