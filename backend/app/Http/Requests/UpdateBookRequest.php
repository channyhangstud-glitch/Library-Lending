<?php

namespace App\Http\Requests;

class UpdateBookRequest extends StoreBookRequest
{
    protected string $required = 'sometimes';

    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('book')) ?? false;
    }
}
