<?php

namespace App\Policies;

use App\Models\Permission;

class PublisherPolicy extends LibraryPolicy
{
    protected string $viewPermission = Permission::CATALOG_VIEW;

    protected string $managePermission = Permission::CATALOG_MANAGE;
}
