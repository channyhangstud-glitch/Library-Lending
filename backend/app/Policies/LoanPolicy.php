<?php

namespace App\Policies;

use App\Models\Permission;
use App\Models\User;

class LoanPolicy extends LibraryPolicy
{
    protected string $viewPermission = Permission::LOANS_VIEW;

    protected string $managePermission = Permission::LOANS_MANAGE;

    public function return(User $user): bool
    {
        return $user->hasPermission($this->managePermission);
    }

    public function renew(User $user): bool
    {
        return $user->hasPermission($this->managePermission);
    }
}
