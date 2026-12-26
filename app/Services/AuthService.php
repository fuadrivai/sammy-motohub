<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;

interface AuthService
{
    public function loginWeb(array $credentials, bool $remember): bool;

    public function loginApi(array $credentials): array;

    public function logoutApi(Authenticatable $user): void;

    public function user(Authenticatable $user): User;
}
