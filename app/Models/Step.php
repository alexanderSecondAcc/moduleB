<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Шаг приготовления рецепта */
class Step extends Model
{
    protected $fillable = ['recipe_id', 'title', 'description', 'order'];

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class)->withTrashed();
    }
}
