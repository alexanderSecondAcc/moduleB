@extends('admin.layout')
@section('title', 'Вход')
@section('content')
<div class="card login">
    <h1>Вход в админ-панель</h1>
    <form method="POST" action="{{ route('admin.login.submit') }}" novalidate>
        @csrf
        <div class="form-group">
            <label for="email">Электронная почта</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" class="@error('email') is-invalid @enderror">
            @error('email') <div class="error">{{ $message }}</div> @enderror
        </div>
        <div class="form-group">
            <label for="password">Пароль</label>
            <input type="password" id="password" name="password" class="@error('password') is-invalid @enderror">
            @error('password') <div class="error">{{ $message }}</div> @enderror
        </div>
        <button type="submit" class="btn" style="width:100%">Войти</button>
    </form>
    {{-- Специальное поле под формой для ошибки неверных учётных данных --}}
    @if (session('auth_error'))
        <div class="auth-error">{{ session('auth_error') }}</div>
    @endif
</div>
@endsection
