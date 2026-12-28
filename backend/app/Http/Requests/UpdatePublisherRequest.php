<?php

namespace App\Http\Requests;

class UpdatePublisherRequest extends StorePublisherRequest
{
    protected string $required = 'sometimes';

    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('publisher')) ?? false;
    }
}
