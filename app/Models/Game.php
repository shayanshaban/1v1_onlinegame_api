<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Game extends Model
{
    protected function casts(): array
    {
        return [
            'game_config_template' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
