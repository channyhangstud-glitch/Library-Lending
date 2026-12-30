<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    protected string $required = 'required';

    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'username' => [$this->required, 'string', 'max:50', Rule::unique('users', 'username')->ignore($this->route('user'))],
            'email' => [$this->required, 'string', 'email', 'max:100', Rule::unique('users', 'email')->ignore($this->route('user'))],
            'role_id' => [$this->required, 'integer', Rule::exists('roles', 'role_id')],
            'password' => [$this->required, 'string', 'min:8'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
