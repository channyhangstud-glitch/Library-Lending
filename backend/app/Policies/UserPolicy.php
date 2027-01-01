<?php

namespace App\Policies;

use App\Models\Permission;
use App\Models\User;

class UserPolicy extends LibraryPolicy
{
    protected string $viewPermission = Permission::USERS_MANAGE;

    protected string $managePermission = Permission::USERS_MANAGE;

    /**
     * Every member is linked to a user account, so whoever manages members needs the list.
     */
    public function viewAny(User $user): bool
    {
        return parent::viewAny($user) || $user->hasPermission(Permission::MEMBERS_MANAGE);
    }
}
