@extends('admin.layout')
@section('title', $recipe->exists ? 'Редактирование рецепта' : 'Новый рецепт')
@section('content')
@php
    // Строки ингредиентов: из old() после ошибки валидации или из БД
    $ingredientRows = old('ingredients', $recipe->exists
        ? $recipe->ingredients->map(fn ($i) => ['id' => $i->id, 'quantity' => (float) $i->pivot->quantity])->all()
        : [['id' => '', 'quantity' => '']]);
    $stepRows = old('steps', [['title' => '', 'description' => '']]);
    $defaultImage = old('default_image', $recipe->exists ? 'existing:' . optional($recipe->images->firstWhere('is_default', true))->id : 'new:0');
@endphp
<div class="card">
    <h1>{{ $recipe->exists ? 'Редактирование рецепта' : 'Новый рецепт' }}</h1>

    <form method="POST" enctype="multipart/form-data" novalidate
          action="{{ $recipe->exists ? route('admin.recipes.update', $recipe) : route('admin.recipes.store') }}">
        @csrf
        @if ($recipe->exists) @method('PUT') @endif

        <div class="form-group">
            <label>Название рецепта *</label>
            <input type="text" name="title" value="{{ old('title', $recipe->title) }}" class="@error('title') is-invalid @enderror">
            @error('title') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="form-group">
            <label>Описание рецепта * (50–250 символов)</label>
            <textarea name="description" class="@error('description') is-invalid @enderror">{{ old('description', $recipe->description) }}</textarea>
            @error('description') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="row">
            <div class="form-group">
                <label>Время приготовления, минут *</label>
                <input type="number" name="cooking_time" value="{{ old('cooking_time', $recipe->cooking_time) }}" class="@error('cooking_time') is-invalid @enderror">
                @error('cooking_time') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="form-group">
                <label>Сложность *</label>
                <select name="difficulty" class="@error('difficulty') is-invalid @enderror">
                    <option value="">— выберите —</option>
                    @foreach (\App\Models\Recipe::DIFFICULTIES as $d)
                        <option value="{{ $d }}" @selected(old('difficulty', $recipe->difficulty) === $d)>{{ $d }}</option>
                    @endforeach
                </select>
                @error('difficulty') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="form-group">
                <label>Категория *</label>
                <select name="category_id" class="@error('category_id') is-invalid @enderror">
                    <option value="">— выберите —</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $recipe->category_id) == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('category_id') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="form-group">
                <label>Цена (хх.хх, больше 100; пусто — бесплатно)</label>
                <input type="text" name="price" value="{{ old('price', $recipe->price > 0 ? number_format($recipe->price, 2, '.', '') : '') }}" class="@error('price') is-invalid @enderror">
                @error('price') <div class="error">{{ $message }}</div> @enderror
            </div>
        </div>

        {{-- ---------- Изображения ---------- --}}
        <div class="card" style="background:#fafafa">
            <label>Фотографии рецепта {{ $recipe->exists ? '' : '*' }} (минимум 2; jpg, jpeg, png, webp; до 2 Мб; от 500px по каждой стороне)</label>

            @if ($recipe->exists && $recipe->images->isNotEmpty())
                <p>Текущие изображения (отметьте «удалить» или выберите изображение по умолчанию):</p>
                <div class="images">
                    @foreach ($recipe->images as $image)
                        <div class="img">
                            <img src="{{ $image->thumbnail_url }}" class="thumb" alt=""><br>
                            <label><input type="radio" name="default_image" value="existing:{{ $image->id }}" @checked($defaultImage === 'existing:' . $image->id)> по умолчанию</label>
                            <label><input type="checkbox" name="delete_images[]" value="{{ $image->id }}" @checked(in_array($image->id, old('delete_images', [])))> удалить</label>
                        </div>
                    @endforeach
                </div>
                <p>Добавить новые изображения:</p>
            @endif

            <input type="file" name="images[]" id="images" multiple accept=".jpg,.jpeg,.png,.webp" class="@if ($errors->has('images') || $errors->has('images.*')) is-invalid @endif">
            @error('images') <div class="error">{{ $message }}</div> @enderror
            @foreach ($errors->get('images.*') as $key => $messages)
                <div class="error">Файл №{{ (int) str_replace('images.', '', $key) + 1 }}: {{ $messages[0] }}</div>
            @endforeach

            {{-- Здесь JS покажет выбор «по умолчанию» для новых файлов --}}
            <div id="new-images" class="images" style="margin-top:8px"></div>
            @error('default_image') <div class="error">{{ $message }}</div> @enderror
        </div>

        {{-- ---------- Ингредиенты ---------- --}}
        <div class="card" style="background:#fafafa">
            <label>Ингредиенты * (минимум 1)</label>
            @error('ingredients') <div class="error">{{ $message }}</div> @enderror
            <div id="ingredients">
                @foreach ($ingredientRows as $i => $row)
                    <div class="row">
                        <div>
                            <select name="ingredients[{{ $i }}][id]" class="@error("ingredients.$i.id") is-invalid @enderror">
                                <option value="">— ингредиент —</option>
                                @foreach ($allIngredients as $ingredient)
                                    <option value="{{ $ingredient->id }}" @selected(($row['id'] ?? '') == $ingredient->id)>{{ $ingredient->title }} ({{ $ingredient->unit }})</option>
                                @endforeach
                            </select>
                            @error("ingredients.$i.id") <div class="error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <input type="text" name="ingredients[{{ $i }}][quantity]" value="{{ $row['quantity'] ?? '' }}" placeholder="Количество" class="@error("ingredients.$i.quantity") is-invalid @enderror">
                            @error("ingredients.$i.quantity") <div class="error">{{ $message }}</div> @enderror
                        </div>
                        <button type="button" class="btn btn-danger" onclick="this.parentNode.remove()">✕</button>
                    </div>
                @endforeach
            </div>
            <button type="button" class="btn btn-grey btn-sm" onclick="addIngredient()">+ ингредиент</button>
        </div>

        {{-- ---------- Шаги (при создании; потом — на странице «Шаги») ---------- --}}
        @if (! $recipe->exists)
            <div class="card" style="background:#fafafa">
                <label>Шаги приготовления * (минимум 1)</label>
                @error('steps') <div class="error">{{ $message }}</div> @enderror
                <div id="steps">
                    @foreach ($stepRows as $i => $row)
                        <div class="row">
                            <div>
                                <input type="text" name="steps[{{ $i }}][title]" value="{{ $row['title'] ?? '' }}" placeholder="Название шага" class="@error("steps.$i.title") is-invalid @enderror">
                                @error("steps.$i.title") <div class="error">{{ $message }}</div> @enderror
                            </div>
                            <div>
                                <input type="text" name="steps[{{ $i }}][description]" value="{{ $row['description'] ?? '' }}" placeholder="Описание шага" class="@error("steps.$i.description") is-invalid @enderror">
                                @error("steps.$i.description") <div class="error">{{ $message }}</div> @enderror
                            </div>
                            <button type="button" class="btn btn-danger" onclick="this.parentNode.remove()">✕</button>
                        </div>
                    @endforeach
                </div>
                <button type="button" class="btn btn-grey btn-sm" onclick="addStep()">+ шаг</button>
            </div>
        @else
            <p><a href="{{ route('admin.recipes.steps.index', $recipe) }}">Управление шагами рецепта →</a></p>
        @endif

        <button type="submit" class="btn">Сохранить</button>
        <a href="{{ route('admin.recipes.index') }}" class="btn btn-grey">Отмена</a>
    </form>
</div>

{{-- Шаблон строки ингредиента для кнопки «+ ингредиент» --}}
<template id="ingredient-template">
    <div class="row">
        <div><select name="ingredients[__i__][id]">
            <option value="">— ингредиент —</option>
            @foreach ($allIngredients as $ingredient)
                <option value="{{ $ingredient->id }}">{{ $ingredient->title }} ({{ $ingredient->unit }})</option>
            @endforeach
        </select></div>
        <div><input type="text" name="ingredients[__i__][quantity]" placeholder="Количество"></div>
        <button type="button" class="btn btn-danger" onclick="this.parentNode.remove()">✕</button>
    </div>
</template>
<template id="step-template">
    <div class="row">
        <div><input type="text" name="steps[__i__][title]" placeholder="Название шага"></div>
        <div><input type="text" name="steps[__i__][description]" placeholder="Описание шага"></div>
        <button type="button" class="btn btn-danger" onclick="this.parentNode.remove()">✕</button>
    </div>
</template>

<script>
    let rowIndex = 1000; // уникальные индексы для новых строк

    function addRow(templateId, containerId) {
        const html = document.getElementById(templateId).innerHTML.replaceAll('__i__', rowIndex++);
        document.getElementById(containerId).insertAdjacentHTML('beforeend', html);
    }
    function addIngredient() { addRow('ingredient-template', 'ingredients'); }
    function addStep() { addRow('step-template', 'steps'); }

    // После выбора файлов показываем их превью и радиокнопку «по умолчанию»
    const currentDefault = @json($defaultImage);
    const hasExisting = {{ $recipe->exists && $recipe->images->isNotEmpty() ? 'true' : 'false' }};
    document.getElementById('images').addEventListener('change', function () {
        const box = document.getElementById('new-images');
        box.innerHTML = '';
        Array.from(this.files).forEach(function (file, index) {
            const checked = (!hasExisting && index === 0) || currentDefault === 'new:' + index;
            box.insertAdjacentHTML('beforeend',
                '<div class="img"><img class="thumb" src="' + URL.createObjectURL(file) + '"><br>' +
                '<label><input type="radio" name="default_image" value="new:' + index + '"' + (checked ? ' checked' : '') + '> по умолчанию</label>' +
                '<small>' + file.name + '</small></div>');
        });
    });
</script>
@endsection
