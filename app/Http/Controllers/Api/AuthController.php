<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $token = Auth::guard('api')->attempt($request->validated());

        if ($token === false) {
            return response()->json([
                'message' => 'Las credenciales no coinciden con nuestros registros.',
                'errors' => ['email' => ['Las credenciales no coinciden con nuestros registros.']],
            ], 422);
        }

        if (! Auth::guard('api')->setToken($token)->user()->is_active) {
            Auth::guard('api')->logout();

            return response()->json([
                'message' => 'Tu cuenta está desactivada. Contacta a un administrador.',
                'errors' => ['email' => ['Tu cuenta está desactivada. Contacta a un administrador.']],
                'code' => 'account_disabled',
            ], 422);
        }

        return $this->respondWithToken($token);
    }

    public function me(Request $request): UserResource
    {
        return UserResource::make($request->user());
    }

    public function refresh(): JsonResponse
    {
        return $this->respondWithToken(Auth::guard('api')->refresh());
    }

    public function logout(): JsonResponse
    {
        Auth::guard('api')->logout();

        return response()->json(['message' => 'Sesión cerrada correctamente.']);
    }

    private function respondWithToken(string $token): JsonResponse
    {
        $guard = Auth::guard('api');

        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => $guard->factory()->getTTL() * 60,
            'user' => UserResource::make($guard->setToken($token)->user()),
        ]);
    }
}
