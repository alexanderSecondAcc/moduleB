@extends('admin.layout')
@section('title', 'Ингредиенты')
@section('content')
<div class="card" style="display:flex;justify-content:space-between;align-items:center">
    <h1 style="margin:0">Ингредиенты</h1>
    <a href="{{ route('admin.ingredients.create') }}" class="btn">+ Добавить ингредиент</a>
</div>
<table>
    <tr><th>Название</th><th>Единица измерения</th><th>Действия</th></tr>
    @forelse ($ingredients as $ingredient)
        <tr>
            <td>{{ $ingredient->title }}</td>
            <td>{{ $ingredient->unit }}</td>
            <td class="actions">
                <a href="{{ route('admin.ingredients.edit', $ingredient) }}" class="btn btn-sm">Изменить</a>
                <form method="POST" action="{{ route('admin.ingredients.destroy', $ingredient) }}" onsubmit="return confirm('Удалить ингредиент? Он удалится и из всех рецептов.')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-danger">Удалить</button>
                </form>
            </td>
        </tr>
    @empty
        <tr><td colspan="3">Ингредиентов пока нет</td></tr>
    @endforelse
</table>
@endsection
