<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Give the admin account the SEED_PASSWORD from .env, unless it already has a password.
     */
    public function run(): void
    {
        $admin = User::firstOrNew(['email' => 'admin@example.com']);

        if ($admin->exists && Hash::isHashed($admin->password_hash)) {
            return;
        }

        $admin->fill([
            'username' => $admin->username ?? 'admin',
            'role_id' => $admin->role_id ?? Role::where('role_name', Role::ADMINISTRATOR)->value('role_id'),
            'password_hash' => config('app.seed_password'),
        ])->save();
    }
}
