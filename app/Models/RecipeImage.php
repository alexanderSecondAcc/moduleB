<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Изображение рецепта (оригинал + копия с водяным знаком + миниатюра) */
class RecipeImage extends Model
{
    protected $fillable = ['recipe_id', 'original_path', 'path', 'thumbnail', 'is_default'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class)->withTrashed();
    }

    /** Относительный URL картинки, например /storage/recipes/1/abc.jpg */
    public function getPathUrlAttribute(): string
    {
        return '/storage/' . $this->path;
    }

    /** Относительный URL миниатюры 350x200 */
    public function getThumbnailUrlAttribute(): string
    {
        return '/storage/' . $this->thumbnail;
    }
}
