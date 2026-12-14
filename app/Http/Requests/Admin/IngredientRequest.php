<?php

namespace App\Http\Requests\Admin;

use App\Models\Ingredient;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Валидация ингредиента: название (обяз., уникальное, до 20 символов) и единица измерения */
class IngredientRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:20', Rule::unique('ingredients')->ignore($this->route('ingredient'))],
            'unit' => ['required', Rule::in(Ingredient::UNITS)],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Введите название ингредиента',
            'title.max' => 'Название ингредиента не должно превышать 20 символов',
            'title.unique' => 'Ингредиент с таким названием уже существует',
            'unit.required' => 'Выберите единицу измерения',
            'unit.in' => 'Единица измерения должна быть одной из: ' . implode(', ', Ingredient::UNITS),
        ];
    }
}
