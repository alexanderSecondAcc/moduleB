<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RecipeRequest;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Services\RecipeImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Управление рецептами в админ-панели */
class RecipeController extends Controller
{
    public function __construct(private RecipeImageService $images)
    {
    }

    /** Список ВСЕХ рецептов (включая удалённые) с фильтрами, сортировкой и пагинацией по 5 */
    public function index(Request $request)
    {
        $query = Recipe::withTrashed()->with(['category', 'defaultImage']);

        $query->when($request->difficulty, fn ($q, $v) => $q->where('difficulty', $v))
            ->when($request->category_id, fn ($q, $v) => $q->where('category_id', $v))
            ->when($request->time, function ($q, $v) {
                match ($v) {
                    'lt15' => $q->where('cooking_time', '<=', 15),
                    '60-120' => $q->whereBetween('cooking_time', [60, 120]),
                    'gt120' => $q->where('cooking_time', '>', 120),
                    default => null,
                };
            })
            ->when($request->price, function ($q, $v) {
                // 0 — бесплатный (доступен без ограничений), > 0 — платный
                $v === 'free' ? $q->where('price', 0) : $q->where('price', '>', 0);
            })
            ->when($request->filled('price_min'), fn ($q) => $q->where('price', '>=', (float) $request->price_min))
            ->when($request->filled('price_max'), fn ($q) => $q->where('price', '<=', (float) $request->price_max))
            ->sorted($request->get('sort', 'newest_desc'));

        return view('admin.recipes.index', [
            'recipes' => $query->paginate(5)->withQueryString(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.recipes.form', $this->formData(new Recipe()));
    }

    public function store(RecipeRequest $request)
    {
        DB::transaction(function () use ($request) {
            $recipe = Recipe::create($this->recipeFields($request));
            $recipe->ingredients()->sync($this->ingredientsSync($request));

            foreach (array_values($request->input('steps')) as $i => $step) {
                $recipe->steps()->create($step + ['order' => $i + 1]);
            }

            $this->saveImages($recipe, $request);
        });

        return redirect()->route('admin.recipes.index')->with('success', 'Рецепт создан');
    }

    public function edit(Recipe $recipe)
    {
        return view('admin.recipes.form', $this->formData($recipe->load(['images', 'ingredients'])));
    }

    public function update(RecipeRequest $request, Recipe $recipe)
    {
        DB::transaction(function () use ($request, $recipe) {
            $titleChanged = $recipe->title !== $request->title;

            $recipe->update($this->recipeFields($request));
            $recipe->ingredients()->sync($this->ingredientsSync($request));

            // Удаляем отмеченные картинки
            foreach ($recipe->images()->whereIn('id', (array) $request->delete_images)->get() as $image) {
                $this->images->delete($image);
            }

            // Если поменялось название — перерисовываем водяной знак на оставшихся картинках
            if ($titleChanged) {
                $this->images->rewatermark($recipe->load('images'));
            }

            $this->saveImages($recipe, $request);
        });

        return redirect()->route('admin.recipes.index')->with('success', 'Рецепт сохранён');
    }

    /** Мягкое удаление (пометка на удаление) */
    public function destroy(Recipe $recipe)
    {
        $recipe->delete();

        return back()->with('success', 'Рецепт помечен на удаление');
    }

    public function restore(Recipe $recipe)
    {
        $recipe->restore();

        return back()->with('success', 'Рецепт восстановлен');
    }

    /** Окончательное удаление: файлы + все связанные данные (каскад в БД) */
    public function forceDelete(Recipe $recipe)
    {
        $this->images->deleteAll($recipe);
        $recipe->forceDelete();

        return back()->with('success', 'Рецепт удалён окончательно');
    }

    // ---------------- вспомогательные методы ----------------

    private function formData(Recipe $recipe): array
    {
        return [
            'recipe' => $recipe,
            'categories' => Category::orderBy('name')->get(),
            'allIngredients' => Ingredient::orderBy('title')->get(),
        ];
    }

    private function recipeFields(RecipeRequest $request): array
    {
        return $request->only(['title', 'description', 'cooking_time', 'difficulty', 'category_id'])
            + ['price' => $request->filled('price') ? $request->price : 0];
    }

    /** [ingredient_id => ['quantity' => x]] для sync() */
    private function ingredientsSync(RecipeRequest $request): array
    {
        return collect($request->input('ingredients'))
            ->mapWithKeys(fn ($row) => [$row['id'] => ['quantity' => $row['quantity']]])
            ->all();
    }

    /** Сохраняет новые картинки и проставляет картинку по умолчанию */
    private function saveImages(Recipe $recipe, RecipeRequest $request): void
    {
        [$type, $value] = explode(':', $request->default_image);
        $defaultId = $type === 'existing' ? (int) $value : null;

        foreach ($request->file('images', []) as $index => $file) {
            $image = $this->images->store($recipe, $file->getRealPath(), $file->extension());
            if ($type === 'new' && (int) $value === $index) {
                $defaultId = $image->id;
            }
        }

        $recipe->images()->update(['is_default' => false]);
        $recipe->images()->whereKey($defaultId)->update(['is_default' => true]);
    }
}
