<?php

namespace App\Http\Controllers\API;

use App\Exceptions\ConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class UserController extends Controller
{
    public function __construct(private readonly UserService $users) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', User::class);

        $query = User::query()
            ->with('role')
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = '%'.$request->string('search').'%';
                $query->where(fn ($query) => $query->where('username', 'like', $search)->orWhere('email', 'like', $search));
            })
            ->orderBy('username')
            ->orderBy('user_id');

        return UserResource::collection($query->paginate(min($request->integer('per_page', 15), 100)));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $this->users->create($request->validated());

        return UserResource::make($user->load('role'))->response()->setStatusCode(201);
    }

    public function show(User $user): UserResource
    {
        $this->authorize('view', $user);

        return UserResource::make($user->load('role'));
    }

    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        $data = $request->validated();

        if ($user->is($request->user()) && $this->locksOut($user, $data)) {
            throw new ConflictException('You cannot change your own role or turn off your own account.');
        }

        return UserResource::make($this->users->update($user, $data, $request->user())->load('role'));
    }

    public function destroy(Request $request, User $user): Response
    {
        $this->authorize('delete', $user);

        if ($user->is($request->user())) {
            throw new ConflictException('You cannot delete your own account.');
        }

        if ($user->member()->exists() || $user->processedLoans()->exists()) {
            throw new ConflictException('Cannot delete a user linked to a member or to loans.');
        }

        $this->users->delete($user);

        return response()->noContent();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function locksOut(User $user, array $data): bool
    {
        return (int) ($data['role_id'] ?? $user->role_id) !== $user->role_id
            || ! ($data['is_active'] ?? true);
    }
}
