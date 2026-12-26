<?php

namespace App\Services\implement;

use App\Models\User;
use App\Services\AuthService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthImplement implements AuthService
{
    public function loginWeb(array $credentials, bool $remember): bool
    {
        if (! Auth::attempt([...$credentials, 'is_active' => true], $remember)) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password tidak sesuai.',
            ]);
        }

        return true;
    }

    public function loginApi(array $credentials): array
    {
        $user = User::where('email', $credentials['email'])
            ->where('is_active', true)
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau password tidak sesuai.'],
            ]);
        }

        $user->tokens()->where('name', 'api')->delete();

        return [
            'token' => $user->createToken('api', ['*'])->plainTextToken,
            'token_type' => 'Bearer',
            'user' => $user,
        ];
    }

    public function logoutApi(Authenticatable $user): void
    {
        $user->currentAccessToken()->delete();
    }

    public function user(Authenticatable $user): User
    {
        return $user instanceof User ? $user : User::findOrFail($user->getAuthIdentifier());
    }
}
