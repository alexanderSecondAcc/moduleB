<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** API доступно только пользователям с ролью «user», остальным — 403 */
class EnsureUserRole
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role !== User::ROLE_USER) {
            return response()->json(['message' => 'Forbidden for you'], 403);
        }

        return $next($request);
    }
}
