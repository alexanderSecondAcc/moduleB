<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Рецепт. SoftDeletes — «мягкое» удаление (deleted_at), можно восстановить.
 */
class Recipe extends Model
{
    use SoftDeletes;

    public const DIFFICULTIES = ['легко', 'средне', 'сложно'];

    /** Варианты сортировки: ключ => [колонка, направление, подпись] */
    public const SORTS = [
        'newest_desc' => ['created_at', 'desc', 'По новизне 🔽'],
        'newest_asc' => ['created_at', 'asc', 'По новизне 🔼'],
        'time_asc' => ['cooking_time', 'asc', 'По времени приготовления 🔼'],
        'time_desc' => ['cooking_time', 'desc', 'По времени приготовления 🔽'],
    ];

    protected $fillable = ['category_id', 'title', 'description', 'cooking_time', 'difficulty', 'price'];

    protected function casts(): array
    {
        return [
            'price' => 'float',
            'cooking_time' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(RecipeImage::class);
    }

    /** Изображение по умолчанию */
    public function defaultImage(): HasOne
    {
        return $this->hasOne(RecipeImage::class)->where('is_default', true);
    }

    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class)->withPivot('quantity');
    }

    public function steps(): HasMany
    {
        return $this->hasMany(Step::class)->orderBy('order');
    }

    public function isFree(): bool
    {
        return $this->price <= 0;
    }

    /** Время приготовления в виде «2 часа», «1 час 20 минут», «25 минут» */
    public function getFormattedTimeAttribute(): string
    {
        return self::formatCookingTime($this->cooking_time);
    }

    public static function formatCookingTime(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;
        $parts = [];

        if ($hours > 0) {
            $parts[] = $hours . ' ' . self::plural($hours, 'час', 'часа', 'часов');
        }
        if ($rest > 0 || $hours === 0) {
            $parts[] = $rest . ' ' . self::plural($rest, 'минута', 'минуты', 'минут');
        }

        return implode(' ', $parts);
    }

    /** Выбор формы слова по числу: 1 час, 2 часа, 5 часов */
    private static function plural(int $n, string $one, string $few, string $many): string
    {
        $n100 = $n % 100;
        $n10 = $n % 10;
        if ($n100 >= 11 && $n100 <= 14) {
            return $many;
        }
        if ($n10 === 1) {
            return $one;
        }
        if ($n10 >= 2 && $n10 <= 4) {
            return $few;
        }

        return $many;
    }

    /**
     * Общий фильтр и сортировка для списка рецептов (используется в API).
     * Параметры: category_id, difficulty, time_min, time_max, price_min, price_max, sort.
     */
    public function scopeFilter(Builder $query, array $f): Builder
    {
        $query
            ->when($f['category_id'] ?? null, fn ($q, $v) => $q->where('category_id', $v))
            ->when($f['difficulty'] ?? null, fn ($q, $v) => $q->where('difficulty', $v))
            ->when(isset($f['time_min']) && $f['time_min'] !== '', fn ($q) => $q->where('cooking_time', '>=', (int) $f['time_min']))
            ->when(isset($f['time_max']) && $f['time_max'] !== '', fn ($q) => $q->where('cooking_time', '<=', (int) $f['time_max']))
            ->when(isset($f['price_min']) && $f['price_min'] !== '', fn ($q) => $q->where('price', '>=', (float) $f['price_min']))
            ->when(isset($f['price_max']) && $f['price_max'] !== '', fn ($q) => $q->where('price', '<=', (float) $f['price_max']));

        return $query->sorted($f['sort'] ?? null);
    }

    /** Сортировка; по умолчанию — сначала новые */
    public function scopeSorted(Builder $query, ?string $sort): Builder
    {
        [$column, $direction] = self::SORTS[$sort] ?? self::SORTS['newest_desc'];

        return $query->orderBy($column, $direction)->orderBy('id', $direction);
    }

    /** Краткое представление рецепта для API (список, избранное) */
    public function toListArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'cooking_time' => $this->cooking_time,
            'difficulty' => $this->difficulty,
            'price' => $this->price,
            'category' => $this->category ? ['id' => $this->category->id, 'name' => $this->category->name] : null,
            'default_image' => $this->defaultImage?->thumbnail_url,
            'formatted_time' => $this->formatted_time,
            'created_at' => $this->created_at?->toJSON(),
        ];
    }
}
