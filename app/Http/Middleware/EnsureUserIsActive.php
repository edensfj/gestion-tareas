<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->is_active) {
            Auth::guard('api')->logout();

            return response()->json([
                'message' => 'Tu cuenta fue desactivada. Contacta a un administrador.',
                'code' => 'account_disabled',
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
