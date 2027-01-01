<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('loan')) ?? false;
    }

    /**
     * Dates are checked against each other, so fill in the ones that are not being changed.
     */
    protected function prepareForValidation(): void
    {
        $loan = $this->route('loan');

        $this->mergeIfMissing([
            'issue_date' => $loan->issue_date->toDateString(),
            'due_date' => $loan->due_date->toDateString(),
            'return_date' => $loan->return_date?->toDateString(),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'member_id' => ['sometimes', 'integer', Rule::exists('members', 'member_id')],
            'copy_id' => ['sometimes', 'integer', Rule::exists('book_copies', 'copy_id')],
            'issue_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after:issue_date'],
            'return_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
        ];
    }
}
