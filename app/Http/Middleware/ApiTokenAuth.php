<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Autenticación por token Bearer para la API REST (el token se guarda como hash SHA-256). */
class ApiTokenAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        $user = $token ? User::where('api_token_hash', hash('sha256', $token))->where('is_active', true)->first() : null;

        if (! $user) {
            return response()->json(['message' => 'Token de API ausente o inválido.'], 401);
        }

        $user->forceFill(['api_token_last_used_at' => now()])->saveQuietly();
        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
