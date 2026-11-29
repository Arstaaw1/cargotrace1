<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    // ─── POST /api/auth/login ─────────────────────────────────────────────────
    public function login(LoginRequest $request): JsonResponse
    {
        if (! Auth::attempt($request->only('email', 'password'))) {
            return response()->json([
                'message' => 'Invalid credentials.',
                'errors'  => ['email' => ['These credentials do not match our records.']],
            ], 401);
        }

        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();
            return response()->json(['message' => 'Account has been deactivated.'], 403);
        }

        // Revoke previous tokens and issue a fresh one
        $user->tokens()->delete();
        $token = $user->createToken('cargotrace-api')->plainTextToken;

        return response()->json([
            'message' => 'Login successful.',
            'data'    => [
                'user'       => $this->userResource($user),
                'token'      => $token,
                'token_type' => 'Bearer',
            ],
        ]);
    }

    // ─── POST /api/auth/register ──────────────────────────────────────────────
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => $request->password,
            'role'     => User::ROLE_CUSTOMER,
            'phone'    => $request->phone,
            'company'  => $request->company,
        ]);

        $token = $user->createToken('cargotrace-api')->plainTextToken;

        return response()->json([
            'message' => 'Registration successful.',
            'data'    => [
                'user'       => $this->userResource($user),
                'token'      => $token,
                'token_type' => 'Bearer',
            ],
        ], 201);
    }

    // ─── POST /api/auth/logout ────────────────────────────────────────────────
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }

    // ─── GET /api/auth/user ───────────────────────────────────────────────────
    public function user(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->userResource($request->user()),
        ]);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────
    private function userResource(User $user): array
    {
        return [
            'id'         => $user->id,
            'name'       => $user->name,
            'email'      => $user->email,
            'role'       => $user->role,
            'role_label' => $user->role_label,
            'phone'      => $user->phone,
            'company'    => $user->company,
            'is_active'  => $user->is_active,
            'initials'   => $user->initials,
            'created_at' => $user->created_at?->toISOString(),
        ];
    }
}
