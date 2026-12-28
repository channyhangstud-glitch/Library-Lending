<?php

namespace App\Http\Requests;

class UpdateCategoryRequest extends StoreCategoryRequest
{
    protected string $required = 'sometimes';

    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('category')) ?? false;
    }
}
