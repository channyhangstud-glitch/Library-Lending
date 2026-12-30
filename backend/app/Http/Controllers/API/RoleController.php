<?php

namespace App\Http\Controllers\API;

use App\Exceptions\ConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\SyncRolePermissionsRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Http\Resources\RoleResource;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class RoleController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Role::class);

        $query = Role::query()
            ->with('permissions')
            ->withCount('users')
            ->orderBy('role_name')
            ->orderBy('role_id');

        return RoleResource::collection($query->paginate(min($request->integer('per_page', 15), 100)));
    }

    public function store(StoreRoleRequest $request): JsonResponse
    {
        $role = Role::create($request->validated());

        return RoleResource::make($role->load('permissions'))->response()->setStatusCode(201);
    }

    public function show(Role $role): RoleResource
    {
        $this->authorize('view', $role);

        return RoleResource::make($role->load('permissions'));
    }

    public function update(UpdateRoleRequest $request, Role $role): RoleResource
    {
        $role->update($request->validated());

        return RoleResource::make($role->load('permissions'));
    }

    public function destroy(Role $role): Response
    {
        $this->authorize('delete', $role);

        if ($role->users()->exists()) {
            throw new ConflictException('Cannot delete a role that still has users.');
        }

        DB::transaction(function () use ($role): void {
            $role->permissions()->detach();
            $role->delete();
        });

        return response()->noContent();
    }

    public function syncPermissions(SyncRolePermissionsRequest $request, Role $role): RoleResource
    {
        $permissionIds = $request->validated()['permissions'];

        if ($role->is($request->user()->role) && ! Permission::whereKey($permissionIds)->where('permission_key', Permission::ROLES_MANAGE)->exists()) {
            throw new ConflictException('You cannot remove role management from your own role.');
        }

        $role->permissions()->sync($permissionIds);

        return RoleResource::make($role->load('permissions'));
    }
}
