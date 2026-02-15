<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function login(string $login, string $password, string $deviceName = 'api'): array
    {
        // Buscar por email o username
        $user = User::where('email', $login)
                     ->orWhere('username', $login)
                     ->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'login' => ['Las credenciales son incorrectas.'],
            ]);
        }

        $user->tokens()->where('name', $deviceName)->delete();
        $token = $user->createToken($deviceName)->plainTextToken;

        return [
            'user'      => $user,
            'token'     => $token,
            'companies' => $user->getCompaniesForApi(),
        ];
    }

    public function register(array $data): array
    {
        $user = User::create([
            'name'     => $data['name'],
            'username' => $data['username'],
            'email'    => $data['email'],
            'password' => $data['password'],
        ]);

        $token = $user->createToken('api')->plainTextToken;

        return [
            'user'      => $user,
            'token'     => $token,
            'companies' => [],
        ];
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()->delete();
        // $user->tokens()->delete();

    }
}