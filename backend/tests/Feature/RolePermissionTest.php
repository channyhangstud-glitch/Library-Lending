<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_sync_role_permissions(): void
    {
        $this->seedRoles();
        $role = Role::factory()->create();
        $permission = Permission::where('permission_key', Permission::LOANS_MANAGE)->firstOrFail();

        $this->withApiToken($this->userWithRole(Role::ADMINISTRATOR))
            ->postJson('/api/v1/roles/'.$role->role_id.'/permissions', ['permissions' => [$permission->permission_id]])
            ->assertOk()
            ->assertJsonPath('data.permissions.0.id', $permission->permission_id);

        $this->assertDatabaseHas('role_permissions', ['role_id' => $role->role_id, 'permission_id' => $permission->permission_id]);
    }

    public function test_librarian_cannot_manage_roles_403(): void
    {
        $this->seedRoles();

        $this->withApiToken($this->userWithRole(Role::LIBRARIAN))
            ->postJson('/api/v1/roles', ['role_name' => 'Guest'])
            ->assertForbidden();
    }

    public function test_librarian_can_view_roles_and_permissions(): void
    {
        $this->seedRoles();
        $librarian = $this->withApiToken($this->userWithRole(Role::LIBRARIAN));

        $librarian->getJson('/api/v1/roles')->assertOk()->assertJsonStructure(['data']);
        $librarian->getJson('/api/v1/permissions')->assertOk()->assertJsonFragment(['permission_key' => Permission::CATALOG_VIEW]);
    }

    public function test_admin_can_create_update_and_delete_role(): void
    {
        $this->seedRoles();
        $admin = $this->withApiToken($this->userWithRole(Role::ADMINISTRATOR));

        $admin->postJson('/api/v1/roles', ['role_name' => 'Guest'])
            ->assertCreated()
            ->assertJsonPath('data.role_name', 'Guest');

        $role = Role::where('role_name', 'Guest')->firstOrFail();

        $admin->patchJson('/api/v1/roles/'.$role->role_id, ['description' => 'Read-only guests'])
            ->assertOk()
            ->assertJsonPath('data.description', 'Read-only guests');

        $admin->deleteJson('/api/v1/roles/'.$role->role_id)->assertNoContent();
        $this->assertModelMissing($role);
    }

    public function test_syncing_nonexistent_permission_returns_422(): void
    {
        $this->seedRoles();
        $role = Role::factory()->create();

        $this->withApiToken($this->userWithRole(Role::ADMINISTRATOR))
            ->postJson('/api/v1/roles/'.$role->role_id.'/permissions', ['permissions' => [99999]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['permissions.0']);
    }

    public function test_cannot_delete_role_that_still_has_users_409(): void
    {
        $this->seedRoles();
        $admin = $this->userWithRole(Role::ADMINISTRATOR);

        $this->withApiToken($admin)
            ->deleteJson('/api/v1/roles/'.$admin->role_id)
            ->assertConflict()
            ->assertJsonPath('message', 'Cannot delete a role that still has users.');

        $this->assertDatabaseHas('roles', ['role_id' => $admin->role_id]);
    }

    public function test_role_permissions_can_all_be_removed(): void
    {
        $this->seedRoles();
        $role = Role::where('role_name', Role::MEMBER)->firstOrFail();

        $this->withApiToken($this->userWithRole(Role::ADMINISTRATOR))
            ->postJson('/api/v1/roles/'.$role->role_id.'/permissions', ['permissions' => []])
            ->assertOk()
            ->assertJsonCount(0, 'data.permissions');
    }

    public function test_cannot_remove_role_management_from_own_role_409(): void
    {
        $this->seedRoles();
        $admin = $this->userWithRole(Role::ADMINISTRATOR);
        $kept = Permission::where('permission_key', Permission::CATALOG_VIEW)->firstOrFail();

        $this->withApiToken($admin)
            ->postJson('/api/v1/roles/'.$admin->role_id.'/permissions', ['permissions' => [$kept->permission_id]])
            ->assertConflict();

        $this->assertTrue($admin->fresh('role.permissions')->hasPermission(Permission::ROLES_MANAGE));
    }
}
