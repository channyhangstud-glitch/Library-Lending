<?php

namespace App\Policies;

use App\Models\Permission;

class RolePolicy extends LibraryPolicy
{
    protected string $viewPermission = Permission::ROLES_VIEW;

    protected string $managePermission = Permission::ROLES_MANAGE;
}
