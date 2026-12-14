@extends('admin.layout')
@section('title', 'Шаг рецепта')
@section('content')
<div class="card">
    <h1>{{ $step->exists ? 'Редактирование шага' : 'Новый шаг' }} — «{{ $recipe->title }}»</h1>
    <form method="POST" novalidate action="{{ $step->exists ? route('admin.steps.update', $step) : route('admin.recipes.steps.store', $recipe) }}">
        @csrf
        @if ($step->exists) @method('PUT') @endif
        <div class="form-group">
            <label>Название шага *</label>
            <input type="text" name="title" value="{{ old('title', $step->title) }}" class="@error('title') is-invalid @enderror">
            @error('title') <div class="error">{{ $message }}</div> @enderror
        </div>
        <div class="form-group">
            <label>Описание шага *</label>
            <textarea name="description" class="@error('description') is-invalid @enderror">{{ old('description', $step->description) }}</textarea>
            @error('description') <div class="error">{{ $message }}</div> @enderror
        </div>
        <button class="btn">Сохранить</button>
        <a href="{{ route('admin.recipes.steps.index', $recipe) }}" class="btn btn-grey">Отмена</a>
    </form>
</div>
@endsection
