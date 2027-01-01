<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use App\Services\ApiTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_user_who_can_then_log_in(): void
    {
        $this->seedRoles();
        $role = Role::where('role_name', Role::LIBRARIAN)->firstOrFail();

        $response = $this->withApiToken($this->userWithRole(Role::ADMINISTRATOR))->postJson('/api/v1/users', [
            'username' => 'new.librarian',
            'email' => 'new.librarian@example.com',
            'role_id' => $role->role_id,
            'password' => 'a-test-password',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.username', 'new.librarian')
            ->assertJsonPath('data.is_active', true)
            ->assertJsonMissingPath('data.password_hash');

        $this->postJson('/api/v1/login', ['email' => 'new.librarian@example.com', 'password' => 'a-test-password'])->assertOk();
    }

    public function test_user_fields_are_validated_422(): void
    {
        $this->seedRoles();
        $existing = User::factory()->create();

        $this->withApiToken($this->userWithRole(Role::ADMINISTRATOR))
            ->postJson('/api/v1/users', [
                'username' => $existing->username,
                'email' => $existing->email,
                'role_id' => 99999,
                'password' => 'short',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['username', 'email', 'role_id', 'password']);
    }

    public function test_editing_user_without_password_keeps_the_old_one(): void
    {
        $this->seedRoles();
        $user = User::factory()->create();

        $this->withApiToken($this->userWithRole(Role::ADMINISTRATOR))
            ->patchJson('/api/v1/users/'.$user->user_id, ['username' => 'renamed'])
            ->assertOk()
            ->assertJsonPath('data.username', 'renamed');

        $this->assertSame($user->password_hash, $user->fresh()->password_hash);
    }

    public function test_new_password_signs_the_user_out(): void
    {
        $this->seedRoles();
        $user = User::factory()->create();
        app(ApiTokenService::class)->issue($user);

        $this->withApiToken($this->userWithRole(Role::ADMINISTRATOR))
            ->patchJson('/api/v1/users/'.$user->user_id, ['password' => 'another-password'])
            ->assertOk();

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_librarian_can_list_but_not_change_users(): void
    {
        $this->seedRoles();
        $user = User::factory()->create();
        $librarian = $this->withApiToken($this->userWithRole(Role::LIBRARIAN));

        $librarian->getJson('/api/v1/users')->assertOk()->assertJsonMissingPath('data.0.password_hash');
        $librarian->postJson('/api/v1/users', [])->assertForbidden();
        $librarian->patchJson('/api/v1/users/'.$user->user_id, ['username' => 'x'])->assertForbidden();
        $librarian->deleteJson('/api/v1/users/'.$user->user_id)->assertForbidden();
    }

    public function test_member_cannot_list_users_403(): void
    {
        $this->seedRoles();

        $this->withApiToken($this->userWithRole(Role::MEMBER))->getJson('/api/v1/users')->assertForbidden();
    }

    public function test_admin_cannot_lock_themselves_out_409(): void
    {
        $this->seedRoles();
        $admin = $this->userWithRole(Role::ADMINISTRATOR);
        $memberRole = Role::where('role_name', Role::MEMBER)->firstOrFail();
        $request = $this->withApiToken($admin);

        $request->patchJson('/api/v1/users/'.$admin->user_id, ['is_active' => false])->assertConflict();
        $request->patchJson('/api/v1/users/'.$admin->user_id, ['role_id' => $memberRole->role_id])->assertConflict();
        $request->deleteJson('/api/v1/users/'.$admin->user_id)->assertConflict();

        $this->assertModelExists($admin);
    }

    public function test_only_users_that_are_not_in_use_can_be_deleted(): void
    {
        $this->seedRoles();
        $linked = Member::factory()->create()->user_id;
        $unused = User::factory()->create();
        $admin = $this->withApiToken($this->userWithRole(Role::ADMINISTRATOR));

        $admin->deleteJson('/api/v1/users/'.$linked)->assertConflict();
        $admin->deleteJson('/api/v1/users/'.$unused->user_id)->assertNoContent();

        $this->assertModelMissing($unused);
    }
}
