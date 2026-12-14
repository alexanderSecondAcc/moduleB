<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Отметка пользователя о прохождении шага */
class StepProgress extends Model
{
    protected $table = 'step_progress';

    protected $fillable = ['user_id', 'step_id', 'completed_at'];

    protected function casts(): array
    {
        return ['completed_at' => 'datetime'];
    }
}
