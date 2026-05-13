<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * @group Authentication
 *
 * Register, login, and manage the authenticated session.
 * Routes marked @unauthenticated do not require a bearer token.
 */
class AuthController extends Controller
{
    /**
     * Register
     *
     * Create a new user account. Returns the user record and an access token.
     *
     * @unauthenticated
     * @response 201 {"success":true,"message":"Registration successful","data":{"user":{"id":"01hx...","name":"Jane Doe","email":"jane@example.com","role":"user","created_at":"2026-05-13T10:00:00+00:00"},"access_token":"1|AbCdEf123456","token_type":"Bearer"}}
     * @response 422 {"success":false,"message":"Validation failed","errors":{"email":["The email has already been taken."]}}
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'role'     => User::ROLE_USER,
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return ApiResponse::created([
            'user'         => new UserResource($user),
            'access_token' => $token,
            'token_type'   => 'Bearer',
        ], 'Registration successful');
    }

    /**
     * Login
     *
     * Authenticate with email and password. Returns a Sanctum bearer token.
     * Previous tokens for the user are revoked (single-session design).
     *
     * @unauthenticated
     * @response 200 {"success":true,"message":"Login successful","data":{"user":{"id":"01hx...","name":"Jane Doe","email":"jane@example.com","role":"user"},"access_token":"1|AbCdEf123456","token_type":"Bearer"}}
     * @response 401 {"success":false,"message":"Invalid credentials"}
     */
    public function login(LoginRequest $request): JsonResponse
    {
        if (!Auth::attempt($request->only('email', 'password'))) {
            return ApiResponse::error('Invalid credentials', [], 401);
        }

        $user = User::where('email', $request->email)->firstOrFail();

        // Revoke previous tokens (single session) — remove if multi-device needed
        $user->tokens()->delete();

        $token = $user->createToken('auth_token')->plainTextToken;

        return ApiResponse::success([
            'user'         => new UserResource($user),
            'access_token' => $token,
            'token_type'   => 'Bearer',
        ], 'Login successful');
    }

    /**
     * Logout
     *
     * Revokes the currently active bearer token. Subsequent requests with the same token will be rejected.
     *
     * @response 200 {"success":true,"message":"Logged out successfully","data":null}
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return ApiResponse::success(null, 'Logged out successfully');
    }

    /**
     * Get Profile
     *
     * Returns the currently authenticated user's profile.
     *
     * @response 200 {"success":true,"message":"Profile retrieved successfully","data":{"id":"01hx...","name":"Jane Doe","email":"jane@example.com","role":"user","created_at":"2026-05-13T10:00:00+00:00"}}
     */
    public function profile(Request $request): JsonResponse
    {
        return ApiResponse::success(
            new UserResource($request->user()),
            'Profile retrieved successfully'
        );
    }
}