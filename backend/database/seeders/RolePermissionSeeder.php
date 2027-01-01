<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [];

        foreach (Permission::allPermissions() as $name) {
            $permissions[$name] = Permission::firstOrCreate(
                ['permission_key' => $name],
                ['description' => ucwords(str_replace(['.', '_'], ' ', $name))],
            );
        }

        $roles = [
            Role::ADMINISTRATOR => Permission::allPermissions(),
            Role::LIBRARIAN => [
                Permission::CATALOG_VIEW,
                Permission::CATALOG_MANAGE,
                Permission::MEMBERS_VIEW,
                Permission::MEMBERS_MANAGE,
                Permission::LOANS_VIEW,
                Permission::LOANS_MANAGE,
                Permission::ROLES_VIEW,
            ],
            Role::MEMBER => [Permission::CATALOG_VIEW],
        ];

        foreach ($roles as $roleName => $permissionNames) {
            $role = Role::firstOrCreate(
                ['role_name' => $roleName],
                ['description' => $roleName.' role'],
            );

            $role->permissions()->syncWithoutDetaching(array_map(
                fn (string $name): int => $permissions[$name]->permission_id,
                $permissionNames,
            ));
        }
    }
}
