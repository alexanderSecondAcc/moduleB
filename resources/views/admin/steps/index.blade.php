@extends('admin.layout')
@section('title', 'Шаги рецепта')
@section('content')
<div class="card" style="display:flex;justify-content:space-between;align-items:center">
    <h1 style="margin:0">Шаги рецепта «{{ $recipe->title }}»</h1>
    <div class="actions">
        <a href="{{ route('admin.recipes.steps.create', $recipe) }}" class="btn">+ Добавить шаг</a>
        <a href="{{ route('admin.recipes.index') }}" class="btn btn-grey">К рецептам</a>
    </div>
</div>
<table>
    <tr><th>№</th><th>Название</th><th>Описание</th><th>Действия</th></tr>
    @foreach ($steps as $step)
        <tr>
            <td>{{ $step->order }}</td>
            <td>{{ $step->title }}</td>
            <td>{{ $step->description }}</td>
            <td class="actions">
                <a href="{{ route('admin.steps.edit', $step) }}" class="btn btn-sm">Изменить</a>
                <form method="POST" action="{{ route('admin.steps.destroy', $step) }}" onsubmit="return confirm('Удалить шаг?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-danger">Удалить</button>
                </form>
            </td>
        </tr>
    @endforeach
</table>
@endsection
