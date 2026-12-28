<?php

namespace Tests;

use App\Models\Role;
use App\Models\User;
use App\Services\ApiTokenService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function withApiToken(User $user): static
    {
        $token = app(ApiTokenService::class)->issue($user);

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    protected function seedRoles(): void
    {
        $this->seed(RolePermissionSeeder::class);
    }

    protected function userWithRoleSlug(string $slug): User
    {
        $role = Role::where('slug', $slug)->firstOrFail();

        return User::factory()->withRole($role)->create();
    }
}
