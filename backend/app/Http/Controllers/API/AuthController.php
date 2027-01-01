<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use App\Services\ApiTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private readonly ApiTokenService $tokens) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $role = Role::where('role_name', Role::MEMBER)->firstOrFail();

        $data = $request->validated();

        $user = User::create([
            'role_id' => $role->role_id,
            'username' => $data['username'],
            'email' => $data['email'],
            'password_hash' => $data['password'],
        ]);

        return response()->json([
            'user' => new UserResource($user->load('role.permissions')),
            'token' => $this->tokens->issue($user),
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        $user = User::with('role.permissions')->where('email', $credentials['email'])->first();

        if ($user === null || ! $user->is_active || ! $this->passwordMatches($credentials['password'], $user)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        return response()->json([
            'user' => new UserResource($user),
            'token' => $this->tokens->issue($user),
        ]);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load('role.permissions'));
    }

    public function logout(Request $request): Response
    {
        $this->tokens->revoke($request->user());

        return response()->noContent();
    }

    /**
     * Imported accounts can hold a placeholder instead of a real hash; those never match.
     */
    private function passwordMatches(string $password, User $user): bool
    {
        return Hash::isHashed($user->password_hash) && Hash::check($password, $user->password_hash);
    }
}
