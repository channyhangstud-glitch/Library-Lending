<?php

namespace App\Http\Requests;

use App\Models\Loan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Loan::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('issue_date')) {
            $this->merge(['issue_date' => today()->toDateString()]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'member_id' => ['required', 'integer', Rule::exists('members', 'member_id')],
            'copy_id' => ['required', 'integer', Rule::exists('book_copies', 'copy_id')],
            'issue_date' => ['sometimes', 'date'],
            'due_date' => ['required', 'date', 'after:issue_date'],
        ];
    }
}
