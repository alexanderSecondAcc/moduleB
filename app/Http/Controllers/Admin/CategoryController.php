<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;

/** CRUD категорий рецептов */
class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::withCount('recipes')->orderBy('name')->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.categories.form', ['category' => new Category()]);
    }

    public function store(CategoryRequest $request)
    {
        Category::create($request->validated());

        return redirect()->route('admin.categories.index')->with('success', 'Категория создана');
    }

    public function edit(Category $category)
    {
        return view('admin.categories.form', compact('category'));
    }

    public function update(CategoryRequest $request, Category $category)
    {
        $category->update($request->validated());

        return redirect()->route('admin.categories.index')->with('success', 'Категория сохранена');
    }

    /** Удалять категорию, в которой есть рецепты, запрещено */
    public function destroy(Category $category)
    {
        if ($category->recipes()->exists()) {
            return back()->with('error', 'Нельзя удалить категорию «' . $category->name . '»: в ней есть рецепты');
        }

        $category->delete();

        return back()->with('success', 'Категория удалена');
    }
}
