<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Категория рецептов */
class Category extends Model
{
    protected $fillable = ['name'];

    /** Все рецепты категории, включая помеченные на удаление */
    public function recipes(): HasMany
    {
        return $this->hasMany(Recipe::class)->withTrashed();
    }
}
