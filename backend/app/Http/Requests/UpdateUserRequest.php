<?php

namespace App\Http\Requests;

class UpdateUserRequest extends StoreUserRequest
{
    protected string $required = 'sometimes';

    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('user')) ?? false;
    }
}
