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
        $role = Role::where('slug', 'member')->firstOrFail();

        $user = User::create([
            ...$request->validated(),
            'role_id' => $role->id,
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

        if ($user === null || ! Hash::check($credentials['password'], $user->password)) {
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
}
