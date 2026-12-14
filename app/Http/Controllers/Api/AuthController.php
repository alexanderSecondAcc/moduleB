<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AuthRequest;
use App\Http\Requests\Api\RegisterRequest;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/** Регистрация и получение Bearer-токена */
class AuthController extends Controller
{
    /** POST /register */
    public function register(RegisterRequest $request)
    {
        User::create([
            'email' => $request->email,
            'password' => $request->password, // хэшируется кастом 'hashed' в модели
            'role' => User::ROLE_USER,
        ]);

        return response()->json(['success' => true], 201);
    }

    /** POST /auth */
    public function auth(AuthRequest $request)
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Invalid data',
                'errors' => ['email' => ['Invalid credentials']],
            ], 422);
        }

        // Администратор через API авторизоваться не может
        if ($user->role !== User::ROLE_USER) {
            return response()->json(['message' => 'Forbidden for you'], 403);
        }

        return response()->json(['token' => $user->createToken('api')->plainTextToken]);
    }
}
