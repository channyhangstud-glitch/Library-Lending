<?php

namespace App\Http\Requests;

class UpdateBookCopyRequest extends StoreBookCopyRequest
{
    protected string $required = 'sometimes';

    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('book_copy')) ?? false;
    }
}
