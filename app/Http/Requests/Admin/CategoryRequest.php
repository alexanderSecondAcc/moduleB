<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Валидация категории: обязательное, уникальное, максимум 40 символов */
class CategoryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:40', Rule::unique('categories')->ignore($this->route('category'))],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Введите название категории',
            'name.max' => 'Название категории не должно превышать 40 символов',
            'name.unique' => 'Категория с таким названием уже существует',
        ];
    }
}
