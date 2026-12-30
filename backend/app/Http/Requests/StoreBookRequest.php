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
            'publisher_id' => [$this->required, 'integer', Rule::exists('publishers', 'publisher_id')],
            'publication_year' => ['nullable', 'integer', 'min:1000', 'max:'.((int) date('Y') + 1)],
            'authors' => ['sometimes', 'array', 'min:1'],
            'authors.*' => ['integer', Rule::exists('authors', 'author_id')],
            'categories' => ['sometimes', 'array'],
            'categories.*' => ['integer', Rule::exists('categories', 'category_id')],
        ];
    }
}
