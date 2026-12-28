<?php

namespace App\Http\Requests;

class UpdateRoleRequest extends StoreRoleRequest
{
    protected string $required = 'sometimes';

    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('role')) ?? false;
    }
}
