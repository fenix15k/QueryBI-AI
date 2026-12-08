<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Autorización por roles: Route::middleware('role:admin'). También expulsa a usuarios desactivados. */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            if ($user) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
            }
            abort(401, 'Sesión no válida.');
        }

        if (! in_array($user->role, $roles, true)) {
            abort(403, 'No tiene permisos para realizar esta acción.');
        }

        return $next($request);
    }
}
