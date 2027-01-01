<?php

namespace Tests;

use App\Models\Role;
use App\Models\User;
use App\Services\ApiTokenService;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    private const TEST_DATABASES = ['LibraryLending', ':memory:'];

    /**
     * RefreshDatabase deletes every table, so refuse to run against any other database.
     *
     * @return array<class-string, int>
     */
    protected function setUpTraits(): array
    {
        $database = config('database.connections.'.config('database.default').'.database');

        if (! in_array($database, self::TEST_DATABASES, true)) {
            throw new RuntimeException("Tests must not run against the database [{$database}]. Run: php artisan config:clear");
        }

        return parent::setUpTraits();
    }

    protected function withApiToken(User $user): static
    {
        $token = app(ApiTokenService::class)->issue($user);

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    protected function seedRoles(): void
    {
        $this->seed([RolePermissionSeeder::class, AdminUserSeeder::class]);
    }

    protected function userWithRole(string $roleName): User
    {
        $role = Role::where('role_name', $roleName)->firstOrFail();

        return User::factory()->withRole($role)->create();
    }
}
