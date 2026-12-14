<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Ингредиент: название + единица измерения */
class Ingredient extends Model
{
    /** Допустимые единицы измерения */
    public const UNITS = ['шт', 'л', 'кг', 'мг', 'ст.л.'];

    protected $fillable = ['title', 'unit'];

    public function recipes(): BelongsToMany
    {
        return $this->belongsToMany(Recipe::class)->withPivot('quantity');
    }
}
