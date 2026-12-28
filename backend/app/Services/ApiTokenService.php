<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;

class ApiTokenService
{
    public function issue(User $user): string
    {
        $plainToken = Str::random(64);

        $user->forceFill(['api_token' => hash('sha256', $plainToken)])->save();

        return $plainToken;
    }

    public function resolve(string $plainToken): ?User
    {
        $hashedToken = hash('sha256', $plainToken);

        $user = User::with('role.permissions')->where('api_token', $hashedToken)->first();

        if ($user === null || ! hash_equals((string) $user->api_token, $hashedToken)) {
            return null;
        }

        return $user;
    }

    public function revoke(User $user): void
    {
        $user->forceFill(['api_token' => null])->save();
    }
}
