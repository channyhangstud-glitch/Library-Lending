<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_member_user_and_returns_token_201(): void
    {
        $this->seedRoles();

        $response = $this->postJson('/api/v1/register', [
            'name' => 'New Reader',
            'email' => 'reader@example.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.email', 'reader@example.com')
            ->assertJsonPath('user.role.slug', 'member')
            ->assertJsonStructure(['token']);

        $this->assertDatabaseHas('users', ['email' => 'reader@example.com', 'role_id' => Role::where('slug', 'member')->value('id')]);
        $this->assertNotNull(User::where('email', 'reader@example.com')->value('api_token'));
    }

    public function test_register_rejects_duplicate_email_422(): void
    {
        $this->seedRoles();

        $this->postJson('/api/v1/register', [
            'name' => 'First Reader',
            'email' => 'reader@example.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ])->assertCreated();

        $this->postJson('/api/v1/register', [
            'name' => 'Second Reader',
            'email' => 'reader@example.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
    }

    public function test_login_returns_token_and_permissions(): void
    {
        $this->seedRoles();

        $this->postJson('/api/v1/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ])->assertOk()
            ->assertJsonPath('user.role.slug', 'admin')
            ->assertJsonFragment(['name' => 'catalog.view'])
            ->assertJsonStructure(['token']);
    }

    public function test_login_rejects_invalid_credentials_422(): void
    {
        $this->seedRoles();

        $this->postJson('/api/v1/login', [
            'email' => 'admin@example.com',
            'password' => 'wrong-password',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
    }

    public function test_missing_token_returns_401(): void
    {
        $this->getJson('/api/v1/books')->assertUnauthorized();
    }

    public function test_invalid_token_returns_401(): void
    {
        $this->withHeader('Authorization', 'Bearer invalid-token')
            ->getJson('/api/v1/books')
            ->assertUnauthorized();
    }

    public function test_me_returns_authenticated_user(): void
    {
        $this->seedRoles();
        $user = $this->userWithRoleSlug('librarian');

        $this->withApiToken($user)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.role.slug', 'librarian');
    }

    public function test_logout_revokes_token(): void
    {
        $this->seedRoles();
        $user = $this->userWithRoleSlug('member');

        $this->withApiToken($user)
            ->postJson('/api/v1/logout')
            ->assertNoContent();

        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'api_token' => null]);
    }
}
