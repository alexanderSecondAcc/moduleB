<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StepRequest;
use App\Models\Recipe;
use App\Models\Step;

/** CRUD шагов конкретного рецепта */
class StepController extends Controller
{
    public function index(Recipe $recipe)
    {
        return view('admin.steps.index', ['recipe' => $recipe, 'steps' => $recipe->steps]);
    }

    public function create(Recipe $recipe)
    {
        return view('admin.steps.form', ['recipe' => $recipe, 'step' => new Step()]);
    }

    public function store(StepRequest $request, Recipe $recipe)
    {
        $recipe->steps()->create($request->validated() + [
            'order' => ($recipe->steps()->max('order') ?? 0) + 1, // новый шаг — в конец
        ]);

        return redirect()->route('admin.recipes.steps.index', $recipe)->with('success', 'Шаг добавлен');
    }

    public function edit(Step $step)
    {
        return view('admin.steps.form', ['recipe' => $step->recipe, 'step' => $step]);
    }

    public function update(StepRequest $request, Step $step)
    {
        $step->update($request->validated());

        return redirect()->route('admin.recipes.steps.index', $step->recipe_id)->with('success', 'Шаг сохранён');
    }

    /** У рецепта должен остаться хотя бы один шаг */
    public function destroy(Step $step)
    {
        if (Step::where('recipe_id', $step->recipe_id)->count() <= 1) {
            return back()->with('error', 'Нельзя удалить единственный шаг: у рецепта должен быть минимум 1 шаг');
        }

        $step->delete();

        return back()->with('success', 'Шаг удалён');
    }
}
