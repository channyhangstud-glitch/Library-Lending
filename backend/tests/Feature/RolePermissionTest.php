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
        $permission = Permission::where('name', Permission::LOANS_MANAGE)->firstOrFail();

        $this->withApiToken($this->userWithRoleSlug('admin'))
            ->postJson('/api/v1/roles/'.$role->id.'/permissions', ['permissions' => [$permission->id]])
            ->assertOk()
            ->assertJsonPath('data.permissions.0.id', $permission->id);

        $this->assertDatabaseHas('role_permissions', ['role_id' => $role->id, 'permission_id' => $permission->id]);
    }

    public function test_librarian_cannot_manage_roles_403(): void
    {
        $this->seedRoles();

        $this->withApiToken($this->userWithRoleSlug('librarian'))
            ->postJson('/api/v1/roles', ['name' => 'Guest', 'slug' => 'guest'])
            ->assertForbidden();
    }

    public function test_librarian_can_view_roles_and_permissions(): void
    {
        $this->seedRoles();
        $librarian = $this->withApiToken($this->userWithRoleSlug('librarian'));

        $librarian->getJson('/api/v1/roles')->assertOk()->assertJsonStructure(['data']);
        $librarian->getJson('/api/v1/permissions')->assertOk()->assertJsonFragment(['name' => Permission::CATALOG_VIEW]);
    }

    public function test_admin_can_create_update_and_delete_role(): void
    {
        $this->seedRoles();
        $admin = $this->withApiToken($this->userWithRoleSlug('admin'));

        $admin->postJson('/api/v1/roles', ['name' => 'Guest', 'slug' => 'guest'])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'guest');

        $role = Role::where('slug', 'guest')->firstOrFail();

        $admin->patchJson('/api/v1/roles/'.$role->id, ['description' => 'Read-only guests'])
            ->assertOk()
            ->assertJsonPath('data.description', 'Read-only guests');

        $admin->deleteJson('/api/v1/roles/'.$role->id)->assertNoContent();
        $this->assertModelMissing($role);
    }

    public function test_syncing_nonexistent_permission_returns_422(): void
    {
        $this->seedRoles();
        $role = Role::factory()->create();

        $this->withApiToken($this->userWithRoleSlug('admin'))
            ->postJson('/api/v1/roles/'.$role->id.'/permissions', ['permissions' => [99999]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['permissions.0']);
    }
}
