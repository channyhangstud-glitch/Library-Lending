<?php

namespace Database\Seeders;

use App\Models\Member;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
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
            $permissions[$name] = Permission::updateOrCreate(
                ['name' => $name],
                ['description' => ucwords(str_replace(['.', '_'], ' ', $name))],
            );
        }

        $roles = [
            'admin' => Permission::allPermissions(),
            'librarian' => [
                Permission::CATALOG_VIEW,
                Permission::CATALOG_MANAGE,
                Permission::MEMBERS_VIEW,
                Permission::MEMBERS_MANAGE,
                Permission::LOANS_VIEW,
                Permission::LOANS_MANAGE,
                Permission::ROLES_VIEW,
            ],
            'member' => [Permission::CATALOG_VIEW],
        ];

        $roleModels = [];

        foreach ($roles as $slug => $permissionNames) {
            $role = Role::updateOrCreate(
                ['slug' => $slug],
                ['name' => ucfirst($slug), 'description' => ucfirst($slug).' role'],
            );

            $role->permissions()->sync(array_map(
                fn (string $name): int => $permissions[$name]->id,
                $permissionNames,
            ));

            $roleModels[$slug] = $role;
        }

        $admin = User::updateOrCreate(
            ['email' => 'admin@example.com'],
            ['name' => 'Library Admin', 'password' => 'password', 'role_id' => $roleModels['admin']->id],
        );

        User::updateOrCreate(
            ['email' => 'librarian@example.com'],
            ['name' => 'Library Librarian', 'password' => 'password', 'role_id' => $roleModels['librarian']->id],
        );

        $memberUser = User::updateOrCreate(
            ['email' => 'member@example.com'],
            ['name' => 'Jane Member', 'password' => 'password', 'role_id' => $roleModels['member']->id],
        );

        Member::updateOrCreate(
            ['user_id' => $memberUser->id],
            [
                'membership_number' => 'MEM-000001',
                'name' => $memberUser->name,
                'email' => $memberUser->email,
                'is_active' => true,
                'joined_at' => now()->subMonths(6)->toDateString(),
            ],
        );
    }
}
