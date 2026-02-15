<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        private AuthService $authService
    ) {}

    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'login'       => 'required|string',
            'password'    => 'required|string',
            'device_name' => 'nullable|string|max:255',
        ]);

        $result = $this->authService->login(
            login: $request->login,
            password: $request->password,
            deviceName: $request->device_name ?? 'web',
        );

        return ApiResponse::success([
            'user' => [
                'uuid'     => $result['user']->uuid,
                'name'     => $result['user']->name,
                'username' => $result['user']->username,
                'email'    => $result['user']->email,
            ],
            'token'     => $result['token'],
            'companies' => $result['companies'],
        ], 'Login exitoso');
    }

    public function register(Request $request): JsonResponse
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users,username',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $result = $this->authService->register($request->only([
            'name', 'username', 'email', 'password',
        ]));

        return ApiResponse::success([
            'user' => [
                'uuid'     => $result['user']->uuid,
                'name'     => $result['user']->name,
                'username' => $result['user']->username,
                'email'    => $result['user']->email,
            ],
            'token'     => $result['token'],
            'companies' => $result['companies'],
        ], 'Registro exitoso', 201);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());

        return ApiResponse::success(null, 'Sesión cerrada');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return ApiResponse::success([
            'uuid'      => $user->uuid,
            'name'      => $user->name,
            'username'  => $user->username,
            'email'     => $user->email,
            'companies' => $user->getCompaniesForApi(),
        ]);
    }
}