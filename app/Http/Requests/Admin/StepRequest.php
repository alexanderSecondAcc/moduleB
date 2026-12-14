<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** Валидация шага рецепта */
class StepRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:40'],
            'description' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Введите название шага',
            'title.max' => 'Название шага не должно превышать 40 символов',
            'description.required' => 'Введите описание шага',
            'description.max' => 'Описание шага не должно превышать 255 символов',
        ];
    }
}
