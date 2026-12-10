<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            return response()->json(['message' => 'No autenticado.'], Response::HTTP_UNAUTHORIZED);
        }

        if (! in_array($user->role->value, $roles, true)) {
            return response()->json(['message' => 'No tienes permisos para realizar esta acción.'], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
