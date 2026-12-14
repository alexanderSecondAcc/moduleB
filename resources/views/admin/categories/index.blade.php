@extends('admin.layout')
@section('title', 'Категории')
@section('content')
<div class="card" style="display:flex;justify-content:space-between;align-items:center">
    <h1 style="margin:0">Категории рецептов</h1>
    <a href="{{ route('admin.categories.create') }}" class="btn">+ Добавить категорию</a>
</div>
<table>
    <tr><th>Название</th><th>Рецептов</th><th>Действия</th></tr>
    @forelse ($categories as $category)
        <tr>
            <td>{{ $category->name }}</td>
            <td>{{ $category->recipes_count }}</td>
            <td class="actions">
                <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm">Изменить</a>
                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Удалить категорию?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-danger">Удалить</button>
                </form>
            </td>
        </tr>
    @empty
        <tr><td colspan="3">Категорий пока нет</td></tr>
    @endforelse
</table>
@endsection
