<?php

namespace App\Models;

use Database\Factories\PermissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['permission_key', 'description'])]
class Permission extends Model
{
    public const CATALOG_VIEW = 'catalog.view';

    public const CATALOG_MANAGE = 'catalog.manage';

    public const MEMBERS_VIEW = 'members.view';

    public const MEMBERS_MANAGE = 'members.manage';

    public const LOANS_VIEW = 'loans.view';

    public const LOANS_MANAGE = 'loans.manage';

    public const ROLES_VIEW = 'roles.view';

    public const ROLES_MANAGE = 'roles.manage';

    public const USERS_MANAGE = 'users.manage';

    /** @use HasFactory<PermissionFactory> */
    use HasFactory;

    protected $primaryKey = 'permission_id';

    public $timestamps = false;

    /**
     * @return list<string>
     */
    public static function allPermissions(): array
    {
        return [
            self::CATALOG_VIEW,
            self::CATALOG_MANAGE,
            self::MEMBERS_VIEW,
            self::MEMBERS_MANAGE,
            self::LOANS_VIEW,
            self::LOANS_MANAGE,
            self::ROLES_VIEW,
            self::ROLES_MANAGE,
            self::USERS_MANAGE,
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_permissions', 'permission_id', 'role_id');
    }
}
