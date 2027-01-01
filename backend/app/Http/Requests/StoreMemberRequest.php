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
            'user_id' => [$this->required, 'integer', Rule::unique('members', 'user_id')->ignore($this->route('member')), Rule::exists('users', 'user_id')],
            'full_name' => [$this->required, 'string', 'max:150'],
            'email' => [$this->required, 'email', 'max:100', Rule::unique('members', 'email')->ignore($this->route('member'))],
            'phone' => ['nullable', 'string', 'max:20'],
            'member_type' => ['sometimes', 'string', Rule::in(Member::types())],
            'status' => ['sometimes', 'string', Rule::in(Member::statuses())],
        ];
    }
}
