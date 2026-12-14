@extends('admin.layout')
@section('title', 'Категория')
@section('content')
<div class="card">
    <h1>{{ $category->exists ? 'Редактирование категории' : 'Новая категория' }}</h1>
    <form method="POST" novalidate action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
        @csrf
        @if ($category->exists) @method('PUT') @endif
        <div class="form-group">
            <label>Название категории *</label>
            <input type="text" name="name" value="{{ old('name', $category->name) }}" class="@error('name') is-invalid @enderror">
            @error('name') <div class="error">{{ $message }}</div> @enderror
        </div>
        <button class="btn">Сохранить</button>
        <a href="{{ route('admin.categories.index') }}" class="btn btn-grey">Отмена</a>
    </form>
</div>
@endsection
