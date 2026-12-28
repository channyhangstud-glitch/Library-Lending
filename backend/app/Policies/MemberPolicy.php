<?php

namespace App\Policies;

use App\Models\Permission;

class MemberPolicy extends LibraryPolicy
{
    protected string $viewPermission = Permission::MEMBERS_VIEW;

    protected string $managePermission = Permission::MEMBERS_MANAGE;
}
