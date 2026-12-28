<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Permission;
use App\Models\Publisher;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PolicyTest extends TestCase
{
    use RefreshDatabase;

    private const MODEL_GROUPS = [
        'catalog' => [Book::class, Author::class, Category::class, Publisher::class, BookCopy::class],
        'members' => [Member::class],
        'loans' => [Loan::class],
        'roles' => [Role::class, Permission::class],
    ];

    private const ABILITIES = [
        'catalog' => ['viewAny', 'view', 'create', 'update', 'delete'],
        'members' => ['viewAny', 'view', 'create', 'update', 'delete'],
        'loans' => ['viewAny', 'view', 'create', 'return', 'renew'],
        'roles' => ['viewAny', 'view', 'create', 'update', 'delete'],
    ];

    private const ROLE_PERMISSIONS = [
        'admin' => [
            Permission::CATALOG_VIEW,
            Permission::CATALOG_MANAGE,
            Permission::MEMBERS_VIEW,
            Permission::MEMBERS_MANAGE,
            Permission::LOANS_VIEW,
            Permission::LOANS_MANAGE,
            Permission::ROLES_VIEW,
            Permission::ROLES_MANAGE,
        ],
        'librarian' => [
            Permission::CATALOG_VIEW,
            Permission::CATALOG_MANAGE,
            Permission::MEMBERS_VIEW,
            Permission::MEMBERS_MANAGE,
            Permission::LOANS_VIEW,
            Permission::LOANS_MANAGE,
            Permission::ROLES_VIEW,
        ],
        'member' => [Permission::CATALOG_VIEW],
    ];

    /**
     * @return array<string, array{string, string, string, bool}>
     */
    public static function permissionMatrix(): array
    {
        $cases = [];

        foreach (self::ROLE_PERMISSIONS as $roleSlug => $grantedPermissions) {
            foreach (self::MODEL_GROUPS as $group => $models) {
                foreach ($models as $modelClass) {
                    foreach (self::ABILITIES[$group] as $ability) {
                        $required = in_array($ability, ['viewAny', 'view'], true)
                            ? $group.'.view'
                            : $group.'.manage';

                        $key = $roleSlug.'_'.$group.'_'.$ability;
                        $cases[$key] = [
                            $roleSlug,
                            $modelClass,
                            $ability,
                            in_array($required, $grantedPermissions, true),
                        ];
                    }
                }
            }
        }

        return $cases;
    }

    #[DataProvider('permissionMatrix')]
    public function test_policy_ability_matches_role_permissions(string $roleSlug, string $modelClass, string $ability, bool $expected): void
    {
        $this->seedRoles();
        $user = $this->userWithRoleSlug($roleSlug);

        $this->assertSame($expected, $user->can($ability, $modelClass));
    }
}
