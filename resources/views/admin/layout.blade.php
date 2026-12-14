<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'Админ-панель') — Кухни мира</title>
    <link rel="stylesheet" href="/css/admin.css">
</head>
<body>
@auth
<div class="header">
    <span class="logo">Кухни мира · 2026 — Год единства народов России</span>
    <a href="{{ route('admin.recipes.index') }}">Рецепты</a>
    <a href="{{ route('admin.ingredients.index') }}">Ингредиенты</a>
    <a href="{{ route('admin.categories.index') }}">Категории</a>
    <a href="{{ route('admin.orders.index') }}">Заказы</a>
    <form method="POST" action="{{ route('admin.logout') }}" style="margin:0">
        @csrf
        <button type="submit">Выйти</button>
    </form>
</div>
@endauth
<div class="container">
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
    @endif
    @yield('content')
</div>
</body>
</html>
