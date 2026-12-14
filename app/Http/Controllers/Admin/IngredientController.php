<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IngredientRequest;
use App\Models\Ingredient;

/** CRUD ингредиентов */
class IngredientController extends Controller
{
    public function index()
    {
        $ingredients = Ingredient::orderBy('title')->get();

        return view('admin.ingredients.index', compact('ingredients'));
    }

    public function create()
    {
        return view('admin.ingredients.form', ['ingredient' => new Ingredient()]);
    }

    public function store(IngredientRequest $request)
    {
        Ingredient::create($request->validated());

        return redirect()->route('admin.ingredients.index')->with('success', 'Ингредиент создан');
    }

    public function edit(Ingredient $ingredient)
    {
        return view('admin.ingredients.form', compact('ingredient'));
    }

    public function update(IngredientRequest $request, Ingredient $ingredient)
    {
        $ingredient->update($request->validated());

        return redirect()->route('admin.ingredients.index')->with('success', 'Ингредиент сохранён');
    }

    /** Удаление: из рецептов ингредиент пропадает автоматически (cascade в таблице ingredient_recipe) */
    public function destroy(Ingredient $ingredient)
    {
        $ingredient->delete();

        return back()->with('success', 'Ингредиент удалён (и из всех рецептов)');
    }
}
