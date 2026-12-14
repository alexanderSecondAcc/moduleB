<?php

namespace App\Http\Requests\Admin;

use App\Models\Recipe;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Валидация формы создания/редактирования рецепта.
 * При создании обязательны: минимум 2 фото, минимум 1 ингредиент, минимум 1 шаг.
 * При редактировании фото можно добавлять/удалять, но в итоге их должно остаться не меньше 2.
 */
class RecipeRequest extends FormRequest
{
    private function isCreate(): bool
    {
        return $this->route('recipe') === null;
    }

    public function rules(): array
    {
        $imageRule = ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=500,min_height=500'];

        $rules = [
            'title' => ['required', 'string', 'max:20'],
            'description' => ['required', 'string', 'min:50', 'max:250'],
            'cooking_time' => ['required', 'integer', 'min:1'],
            'difficulty' => ['required', Rule::in(Recipe::DIFFICULTIES)],
            'category_id' => ['required', 'exists:categories,id'],
            // Цена необязательна (пусто = 0 = бесплатно), если указана — формат xx.xx и больше 100
            'price' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/', 'numeric', 'gt:100'],

            'images' => $this->isCreate() ? ['required', 'array', 'min:2'] : ['nullable', 'array'],
            'images.*' => $imageRule,
            'delete_images' => ['nullable', 'array'],
            'default_image' => ['required', 'string'],

            'ingredients' => ['required', 'array', 'min:1'],
            'ingredients.*.id' => ['required', 'distinct', 'exists:ingredients,id'],
            'ingredients.*.quantity' => ['required', 'numeric', 'gt:0'],
        ];

        if ($this->isCreate()) {
            $rules['steps'] = ['required', 'array', 'min:1'];
            $rules['steps.*.title'] = ['required', 'string', 'max:40'];
            $rules['steps.*.description'] = ['required', 'string', 'max:255'];
        }

        return $rules;
    }

    /** Дополнительные проверки: итоговое количество фото и выбор фото по умолчанию */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['images', 'images.*'])) {
                    return;
                }
                $recipe = $this->route('recipe');
                $existing = $recipe ? $recipe->images()->count() : 0;
                $deleted = $recipe ? $recipe->images()->whereIn('id', (array) $this->input('delete_images', []))->count() : 0;
                $new = count($this->file('images', []));

                if ($existing - $deleted + $new < 2) {
                    $validator->errors()->add('images', 'У рецепта должно быть минимум 2 изображения');
                }

                // default_image: "new:{индекс}" или "existing:{id}"
                [$type, $value] = array_pad(explode(':', (string) $this->input('default_image')), 2, null);
                $valid = ($type === 'new' && isset($this->file('images', [])[(int) $value]))
                    || ($type === 'existing' && $recipe && $recipe->images()->whereKey($value)->exists()
                        && ! in_array($value, (array) $this->input('delete_images', [])));
                if (! $valid) {
                    $validator->errors()->add('default_image', 'Выберите изображение по умолчанию (не из удаляемых)');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Введите название рецепта',
            'title.max' => 'Название рецепта не должно превышать 20 символов',
            'description.required' => 'Введите описание рецепта',
            'description.min' => 'Описание рецепта должно содержать минимум 50 символов',
            'description.max' => 'Описание рецепта не должно превышать 250 символов',
            'cooking_time.required' => 'Укажите время приготовления',
            'cooking_time.integer' => 'Время приготовления должно быть целым числом (минуты)',
            'cooking_time.min' => 'Время приготовления должно быть больше 0',
            'difficulty.required' => 'Выберите сложность',
            'difficulty.in' => 'Сложность должна быть: легко, средне или сложно',
            'category_id.required' => 'Выберите категорию',
            'category_id.exists' => 'Выбранная категория не существует',
            'price.regex' => 'Цена должна быть в формате хх.хх (например 150.50)',
            'price.numeric' => 'Цена должна быть числом',
            'price.gt' => 'Цена должна быть больше 100',
            'images.required' => 'Загрузите минимум 2 изображения',
            'images.min' => 'Загрузите минимум 2 изображения',
            'images.*.image' => 'Файл должен быть изображением',
            'images.*.mimes' => 'Допустимые форматы изображений: jpg, jpeg, png, webp',
            'images.*.max' => 'Размер изображения не должен превышать 2 Мб',
            'images.*.dimensions' => 'Изображение должно быть не меньше 500px по каждой стороне',
            'default_image.required' => 'Выберите изображение по умолчанию',
            'ingredients.required' => 'Добавьте хотя бы один ингредиент',
            'ingredients.min' => 'Добавьте хотя бы один ингредиент',
            'ingredients.*.id.required' => 'Выберите ингредиент',
            'ingredients.*.id.distinct' => 'Этот ингредиент уже добавлен',
            'ingredients.*.id.exists' => 'Ингредиент не найден',
            'ingredients.*.quantity.required' => 'Укажите количество',
            'ingredients.*.quantity.numeric' => 'Количество должно быть числом',
            'ingredients.*.quantity.gt' => 'Количество должно быть больше 0',
            'steps.required' => 'Добавьте хотя бы один шаг',
            'steps.min' => 'Добавьте хотя бы один шаг',
            'steps.*.title.required' => 'Введите название шага',
            'steps.*.title.max' => 'Название шага не должно превышать 40 символов',
            'steps.*.description.required' => 'Введите описание шага',
            'steps.*.description.max' => 'Описание шага не должно превышать 255 символов',
        ];
    }
}
