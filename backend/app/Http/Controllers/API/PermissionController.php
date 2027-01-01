<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\PermissionResource;
use App\Models\Permission;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PermissionController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Permission::class);

        return PermissionResource::collection(Permission::orderBy('permission_key')->get());
    }

    public function show(Permission $permission): PermissionResource
    {
        $this->authorize('view', $permission);

        return PermissionResource::make($permission);
    }
}
