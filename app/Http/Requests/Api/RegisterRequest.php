<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Регистрация: email — обязательный, валидный, уникальный;
 * password — минимум 5 символов, латиница, строчная + прописная буква, спецсимвол (# _ - $).
 */
class RegisterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:5', function (string $attribute, mixed $value, \Closure $fail) {
                if (! is_string($value)) {
                    return;
                }
                if (! preg_match('/^[A-Za-z0-9#_\-$]+$/', $value)) {
                    $fail('The password may contain only latin letters, digits and special characters # _ - $');
                }
                if (! preg_match('/[a-z]/', $value)) {
                    $fail('The password must contain at least one lowercase letter');
                }
                if (! preg_match('/[A-Z]/', $value)) {
                    $fail('The password must contain at least one uppercase letter');
                }
                if (! preg_match('/[#_\-$]/', $value)) {
                    $fail('The password must contain at least one special character (# _ - $)');
                }
            }],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'The email has already been taken',
        ];
    }
}
