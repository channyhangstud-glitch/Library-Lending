<?php

namespace App\Services;

use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

class ApiTokenService
{
    private const TOKEN_NAME = 'api';

    public function issue(User $user): string
    {
        $this->revoke($user);

        return $user->createToken(self::TOKEN_NAME)->plainTextToken;
    }

    public function resolve(string $plainToken): ?User
    {
        $user = PersonalAccessToken::findToken($plainToken)?->tokenable()->with('role.permissions')->first();

        if (! $user instanceof User || ! $user->is_active) {
            return null;
        }

        return $user;
    }

    public function revoke(User $user): void
    {
        $user->tokens()->delete();
    }
}
