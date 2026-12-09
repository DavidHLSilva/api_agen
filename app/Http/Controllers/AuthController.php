<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use PHPOpenSourceSaver\JWTAuth\JWTAuth;
use PHPOpenSourceSaver\JWTAuth\JWTGuard;

class AuthController extends Controller
{
    public function __construct(private readonly JWTAuth $auth) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $token = $this->guard()->attempt([
            'correo' => $credentials['correo'],
            'password' => $credentials['contrasenia'],
        ]);

        if (! $token) {
            return response()->json(['message' => 'Credenciales inválidas.'], 401);
        }

        /** @var User $user */
        $user = $this->guard()->user();

        if (! $user->activo) {
            return response()->json(['message' => 'El usuario se encuentra inactivo.'], 401);
        }

        return $this->tokenResponse($token, $user);
    }

    public function me(): JsonResponse
    {
        return (new UserResource(request()->user('api')))->response();
    }

    public function refresh(): JsonResponse
    {
        /** @var User $user */
        $user = request()->user('api');
        $oldToken = request()->bearerToken();
        $token = $this->guard()->login($user);
        $this->auth->setToken($oldToken)->invalidate();

        return $this->tokenResponse($token, $user);
    }

    public function logout(): JsonResponse
    {
        $this->guard()->logout();

        return response()->json(status: 204);
    }

    private function tokenResponse(string $token, User $user): JsonResponse
    {
        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => $this->auth->factory()->getTTL() * 60,
            'user' => (new UserResource($user))->resolve(),
        ]);
    }

    private function guard(): JWTGuard
    {
        return auth('api');
    }
}
