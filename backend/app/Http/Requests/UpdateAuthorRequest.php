<?php

namespace App\Http\Requests;

class UpdateAuthorRequest extends StoreAuthorRequest
{
    protected string $required = 'sometimes';

    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('author')) ?? false;
    }
}
