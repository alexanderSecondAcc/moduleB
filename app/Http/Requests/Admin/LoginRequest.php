<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** Валидация формы входа в админ-панель */
class LoginRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Введите электронную почту',
            'email.email' => 'Электронная почта указана в неверном формате',
            'password.required' => 'Введите пароль',
        ];
    }
}
