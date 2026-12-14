@extends('admin.layout')
@section('title', 'Рецепты')
@section('content')
<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center">
        <h1>Рецепты</h1>
        <a href="{{ route('admin.recipes.create') }}" class="btn">+ Добавить рецепт</a>
    </div>

    {{-- Фильтры и сортировка --}}
    <form method="GET" class="filters">
        <div class="form-group">
            <label>Сложность</label>
            <select name="difficulty">
                <option value="">Любая</option>
                @foreach (\App\Models\Recipe::DIFFICULTIES as $d)
                    <option value="{{ $d }}" @selected(request('difficulty') === $d)>{{ $d }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label>Время приготовления</label>
            <select name="time">
                <option value="">Любое</option>
                <option value="lt15" @selected(request('time') === 'lt15')>до 15 минут</option>
                <option value="60-120" @selected(request('time') === '60-120')>60–120 минут</option>
                <option value="gt120" @selected(request('time') === 'gt120')>свыше 120 минут</option>
            </select>
        </div>
        <div class="form-group">
            <label>Категория</label>
            <select name="category_id">
                <option value="">Все</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label>Стоимость</label>
            <select name="price">
                <option value="">Любая</option>
                <option value="free" @selected(request('price') === 'free')>0 — бесплатно</option>
                <option value="paid" @selected(request('price') === 'paid')>Платные</option>
            </select>
        </div>
        <div class="form-group" style="min-width:90px">
            <label>Цена от</label>
            <input type="number" name="price_min" value="{{ request('price_min') }}" step="0.01" min="0">
        </div>
        <div class="form-group" style="min-width:90px">
            <label>Цена до</label>
            <input type="number" name="price_max" value="{{ request('price_max') }}" step="0.01" min="0">
        </div>
        <div class="form-group">
            <label>Сортировка</label>
            <select name="sort">
                @foreach (\App\Models\Recipe::SORTS as $key => $sort)
                    <option value="{{ $key }}" @selected(request('sort', 'newest_desc') === $key)>{{ $sort[2] }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn">Применить</button>
        <a href="{{ route('admin.recipes.index') }}" class="btn btn-grey">Сбросить</a>
    </form>
</div>

<table>
    <tr>
        <th>Фото</th><th>Название</th><th>Время</th><th>Стоимость</th><th>Сложность</th><th>Категория</th><th>Действия</th>
    </tr>
    @forelse ($recipes as $recipe)
        <tr class="{{ $recipe->trashed() ? 'deleted' : '' }}">
            <td>
                @if ($recipe->defaultImage)
                    <img src="{{ $recipe->defaultImage->thumbnail_url }}" class="thumb" alt="">
                @endif
            </td>
            <td>
                {{ $recipe->title }}
                @if ($recipe->trashed())
                    <br><span class="badge badge-red">Помечен на удаление</span>
                @endif
            </td>
            <td>{{ $recipe->formatted_time }}</td>
            <td>{{ $recipe->price > 0 ? number_format($recipe->price, 2, '.', ' ') . ' ₽' : 'Бесплатно' }}</td>
            <td>{{ $recipe->difficulty }}</td>
            <td>{{ $recipe->category->name }}</td>
            <td>
                <div class="actions">
                    @if ($recipe->trashed())
                        <form method="POST" action="{{ route('admin.recipes.restore', $recipe) }}">
                            @csrf @method('PATCH')
                            <button class="btn btn-sm btn-success">Восстановить</button>
                        </form>
                        <form method="POST" action="{{ route('admin.recipes.force', $recipe) }}" onsubmit="return confirm('Удалить рецепт окончательно? Все данные будут удалены.')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-danger">Удалить навсегда</button>
                        </form>
                    @else
                        <a href="{{ route('admin.recipes.edit', $recipe) }}" class="btn btn-sm">Изменить</a>
                        <a href="{{ route('admin.recipes.steps.index', $recipe) }}" class="btn btn-sm btn-grey">Шаги</a>
                        <form method="POST" action="{{ route('admin.recipes.destroy', $recipe) }}" onsubmit="return confirm('Пометить рецепт на удаление?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-danger">Удалить</button>
                        </form>
                    @endif
                </div>
            </td>
        </tr>
    @empty
        <tr><td colspan="7">Рецептов не найдено</td></tr>
    @endforelse
</table>
@include('admin.pagination', ['paginator' => $recipes])
@endsection
