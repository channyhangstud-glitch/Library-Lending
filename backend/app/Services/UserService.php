<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class UserService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): User
    {
        return User::create($this->columns($data));
    }

    /**
     * A new password signs the person out everywhere, unless they changed it themselves.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data, User $changedBy): User
    {
        return DB::transaction(function () use ($user, $data, $changedBy): User {
            $user->update($this->columns($data));

            if (isset($data['password']) && ! $user->is($changedBy)) {
                $user->tokens()->delete();
            }

            return $user;
        });
    }

    public function delete(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->tokens()->delete();
            $user->delete();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function columns(array $data): array
    {
        $columns = Arr::except($data, 'password');

        if (isset($data['password'])) {
            $columns['password_hash'] = $data['password'];
        }

        return $columns;
    }
}
