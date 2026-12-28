<?php

namespace App\Http\Requests;

use App\Models\BookCopy;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookCopyRequest extends FormRequest
{
    protected string $required = 'required';

    public function authorize(): bool
    {
        return $this->user()?->can('create', BookCopy::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'book_id' => [$this->required, 'integer', Rule::exists('books', 'id')],
            'barcode' => [$this->required, 'string', 'max:100', Rule::unique('book_copies', 'barcode')->ignore($this->route('book_copy'))],
            'status' => ['sometimes', 'string', Rule::in(BookCopy::statuses())],
            'location' => ['nullable', 'string', 'max:100'],
            'acquired_at' => ['nullable', 'date'],
        ];
    }
}
