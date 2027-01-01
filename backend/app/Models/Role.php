<?php

namespace App\Models;

use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['role_name', 'description'])]
class Role extends Model
{
    public const ADMINISTRATOR = 'Administrator';

    public const LIBRARIAN = 'Librarian';

    public const MEMBER = 'Member';

    /** @use HasFactory<RoleFactory> */
    use HasFactory;

    protected $primaryKey = 'role_id';

    public $timestamps = false;

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role_id');
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions', 'role_id', 'permission_id');
    }
}
