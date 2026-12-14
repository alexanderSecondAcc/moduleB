<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Recipe;
use Illuminate\Http\Request;

/** Просмотр рецептов (помеченные на удаление не показываются — работает SoftDeletes) */
class RecipeController extends Controller
{
    /** GET /recipes — список с фильтрами, сортировкой и пагинацией */
    public function index(Request $request)
    {
        $perPage = max(1, min(100, (int) $request->get('per_page', 5)));

        $recipes = Recipe::with(['category', 'defaultImage'])
            ->filter($request->only(['category_id', 'difficulty', 'time_min', 'time_max', 'price_min', 'price_max', 'sort']))
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (Recipe $recipe) => $recipe->toListArray());

        return response()->json($recipes);
    }

    /** GET /recipes/{id} — подробная информация */
    public function show(int $id)
    {
        $recipe = Recipe::with(['category', 'images', 'ingredients', 'steps'])->find($id);

        if (! $recipe) {
            return response()->json(['message' => 'Recipe not found'], 404);
        }

        return response()->json([
            'id' => $recipe->id,
            'title' => $recipe->title,
            'description' => $recipe->description,
            'cooking_time' => $recipe->cooking_time,
            'difficulty' => $recipe->difficulty,
            'price' => $recipe->price,
            'category' => ['id' => $recipe->category->id, 'name' => $recipe->category->name],
            'images' => $recipe->images->map(fn ($image) => [
                'id' => $image->id,
                'path' => $image->path_url,
                'thumbnail' => $image->thumbnail_url,
                'is_default' => $image->is_default,
            ]),
            'ingredients' => $recipe->ingredients->map(fn ($ingredient) => [
                'id' => $ingredient->id,
                'title' => $ingredient->title,
                'pivot' => [
                    'quantity' => (float) $ingredient->pivot->quantity,
                    'unit' => $ingredient->unit,
                ],
            ]),
            'steps' => $recipe->steps->map(fn ($step) => [
                'id' => $step->id,
                'title' => $step->title,
                'description' => $step->description,
                'order' => $step->order,
            ]),
            'formatted_time' => $recipe->formatted_time,
            'created_at' => $recipe->created_at?->toJSON(),
        ]);
    }
}
