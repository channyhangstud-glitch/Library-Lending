<?php

namespace App\Http\Requests;

class UpdateMemberRequest extends StoreMemberRequest
{
    protected string $required = 'sometimes';

    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('member')) ?? false;
    }
}
