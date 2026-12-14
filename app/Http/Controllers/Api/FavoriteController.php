<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Recipe;
use Illuminate\Http\Request;

/** Избранные рецепты пользователя */
class FavoriteController extends Controller
{
    /** GET /favorites */
    public function index(Request $request)
    {
        $recipes = $request->user()->favoriteRecipes()
            ->with(['category', 'defaultImage'])
            ->orderByPivot('created_at', 'desc')
            ->get();

        return response()->json($recipes->map(function (Recipe $recipe) {
            $data = $recipe->toListArray();
            unset($data['category'], $data['created_at']);
            $data['favorited_at'] = $recipe->pivot->created_at?->toJSON();

            return $data;
        }));
    }

    /** POST /favorites {recipe_id} */
    public function store(Request $request)
    {
        $request->validate(['recipe_id' => ['required', 'integer']]);

        $recipe = Recipe::find($request->recipe_id);
        if (! $recipe) {
            return response()->json(['message' => 'Recipe not found'], 404);
        }

        $favorites = $request->user()->favoriteRecipes();
        if ($favorites->whereKey($recipe->id)->exists()) {
            return response()->json(['message' => 'Recipe already in favorites'], 409);
        }

        $request->user()->favoriteRecipes()->attach($recipe->id);

        return response()->json(['success' => true, 'message' => 'Recipe added to favorites'], 201);
    }

    /** DELETE /favorites/{recipeId} */
    public function destroy(Request $request, int $recipeId)
    {
        $detached = $request->user()->favoriteRecipes()->detach($recipeId);

        if (! $detached) {
            return response()->json(['message' => 'Favorite not found'], 404);
        }

        return response()->json(['success' => true, 'message' => 'Recipe removed from favorites']);
    }
}
