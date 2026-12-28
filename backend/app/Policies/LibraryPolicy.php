<?php

namespace App\Policies;

use App\Models\User;

abstract class LibraryPolicy
{
    protected string $viewPermission;

    protected string $managePermission;

    public function viewAny(User $user): bool
    {
        return $user->hasPermission($this->viewPermission);
    }

    public function view(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission($this->managePermission);
    }

    public function update(User $user): bool
    {
        return $this->create($user);
    }

    public function delete(User $user): bool
    {
        return $this->create($user);
    }
}
