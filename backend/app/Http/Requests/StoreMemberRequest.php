<?php

namespace App\Http\Requests;

use App\Models\Member;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMemberRequest extends FormRequest
{
    protected string $required = 'required';

    public function authorize(): bool
    {
        return $this->user()?->can('create', Member::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['nullable', 'integer', Rule::unique('members', 'user_id')->ignore($this->route('member')), Rule::exists('users', 'id')],
            'membership_number' => ['sometimes', 'string', 'max:50', Rule::unique('members', 'membership_number')->ignore($this->route('member'))],
            'name' => [$this->required, 'string', 'max:255'],
            'email' => [$this->required, 'email', 'max:255', Rule::unique('members', 'email')->ignore($this->route('member'))],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
            'joined_at' => [$this->required, 'date'],
        ];
    }
}
