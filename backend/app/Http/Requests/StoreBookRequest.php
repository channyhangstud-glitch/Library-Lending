<?php

namespace App\Http\Requests;

use App\Models\Book;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookRequest extends FormRequest
{
    protected string $required = 'required';

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Book::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => [$this->required, 'string', 'max:255'],
            'isbn' => [$this->required, 'string', 'max:20', Rule::unique('books', 'isbn')->ignore($this->route('book'))],
            'publisher_id' => ['nullable', 'integer', Rule::exists('publishers', 'id')],
            'publication_year' => ['nullable', 'integer', 'min:1000', 'max:'.((int) date('Y') + 1)],
            'edition' => ['nullable', 'string', 'max:50'],
            'language' => ['sometimes', 'string', 'max:20'],
            'pages' => ['nullable', 'integer', 'min:1'],
            'description' => ['nullable', 'string'],
            'authors' => ['sometimes', 'array', 'min:1'],
            'authors.*' => ['integer', Rule::exists('authors', 'id')],
            'categories' => ['sometimes', 'array', 'min:1'],
            'categories.*' => ['integer', Rule::exists('categories', 'id')],
        ];
    }
}
