@extends('admin.layout')
@section('title', 'Ингредиент')
@section('content')
<div class="card">
    <h1>{{ $ingredient->exists ? 'Редактирование ингредиента' : 'Новый ингредиент' }}</h1>
    <form method="POST" novalidate action="{{ $ingredient->exists ? route('admin.ingredients.update', $ingredient) : route('admin.ingredients.store') }}">
        @csrf
        @if ($ingredient->exists) @method('PUT') @endif
        <div class="form-group">
            <label>Название ингредиента *</label>
            <input type="text" name="title" value="{{ old('title', $ingredient->title) }}" class="@error('title') is-invalid @enderror">
            @error('title') <div class="error">{{ $message }}</div> @enderror
        </div>
        <div class="form-group">
            <label>Единица измерения *</label>
            <select name="unit" class="@error('unit') is-invalid @enderror">
                <option value="">— выберите —</option>
                @foreach (\App\Models\Ingredient::UNITS as $unit)
                    <option value="{{ $unit }}" @selected(old('unit', $ingredient->unit) === $unit)>{{ $unit }}</option>
                @endforeach
            </select>
            @error('unit') <div class="error">{{ $message }}</div> @enderror
        </div>
        <button class="btn">Сохранить</button>
        <a href="{{ route('admin.ingredients.index') }}" class="btn btn-grey">Отмена</a>
    </form>
</div>
@endsection
