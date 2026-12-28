<?php

namespace App\Http\Requests;

use App\Models\Author;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAuthorRequest extends FormRequest
{
    protected string $required = 'required';

    public function authorize(): bool
    {
        return $this->user()?->can('create', Author::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => [$this->required, 'string', 'max:255', Rule::unique('authors', 'name')->ignore($this->route('author'))],
            'bio' => ['nullable', 'string'],
            'birth_date' => ['nullable', 'date', 'before:today'],
        ];
    }
}
