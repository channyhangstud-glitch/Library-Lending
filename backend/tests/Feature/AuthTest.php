<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_member_user_and_returns_token_201(): void
    {
        $this->seedRoles();

        $response = $this->postJson('/api/v1/register', [
            'username' => 'new.reader',
            'email' => 'reader@example.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.email', 'reader@example.com')
            ->assertJsonPath('user.role.role_name', Role::MEMBER)
            ->assertJsonStructure(['token']);

        $this->assertDatabaseHas('users', ['email' => 'reader@example.com', 'role_id' => Role::where('role_name', Role::MEMBER)->value('role_id')]);
        $this->withHeader('Authorization', 'Bearer '.$response->json('token'))->getJson('/api/v1/me')->assertOk();
    }

    public function test_register_rejects_duplicate_email_422(): void
    {
        $this->seedRoles();

        $this->postJson('/api/v1/register', [
            'username' => 'first.reader',
            'email' => 'reader@example.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ])->assertCreated();

        $this->postJson('/api/v1/register', [
            'username' => 'second.reader',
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
            ->assertJsonPath('user.role.role_name', Role::ADMINISTRATOR)
            ->assertJsonFragment(['permission_key' => 'catalog.view'])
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
        $user = $this->userWithRole(Role::LIBRARIAN);

        $this->withApiToken($user)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->user_id)
            ->assertJsonPath('data.role.role_name', Role::LIBRARIAN);
    }

    public function test_logout_revokes_token(): void
    {
        $this->seedRoles();
        $user = $this->userWithRole(Role::MEMBER);

        $this->withApiToken($user)
            ->postJson('/api/v1/logout')
            ->assertNoContent();

        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_rejects_inactive_account_422(): void
    {
        User::factory()->inactive()->create(['email' => 'inactive@example.com']);

        $this->postJson('/api/v1/login', [
            'email' => 'inactive@example.com',
            'password' => 'password',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
    }

    public function test_deactivated_user_token_returns_401(): void
    {
        $this->seedRoles();
        $user = $this->userWithRole(Role::LIBRARIAN);
        $this->withApiToken($user);
        $user->update(['is_active' => false]);

        $this->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_login_rejects_account_with_placeholder_hash_422(): void
    {
        $user = User::factory()->create(['email' => 'sample@example.com']);
        DB::table('users')->where('user_id', $user->user_id)->update(['password_hash' => 'SAMPLE_NOT_A_REAL_HASH']);

        $this->postJson('/api/v1/login', [
            'email' => 'sample@example.com',
            'password' => 'SAMPLE_NOT_A_REAL_HASH',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
    }
}
