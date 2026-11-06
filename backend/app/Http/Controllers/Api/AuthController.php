<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    /**
     * Authenticate user and issue access token.
     */
    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            Log::channel('stdout')->warning('auth.login_failed', [
                'event' => 'auth.login_failed',
                'actor' => ['user_id' => $user?->id ?? 'guest'],
                'action' => 'authenticate_user',
                'reason' => 'invalid_credentials',
            ]);

            return response()->json([
                'message' => 'Invalid credentials.',
            ], 401);
        }

        $token = $user->createToken('api_token')->plainTextToken;

        Log::channel('stdout')->info('auth.login_succeeded', [
            'event' => 'auth.login_succeeded',
            'actor' => ['user_id' => $user->id],
            'action' => 'authenticate_user',
            'reason' => 'authenticated_successfully',
        ]);

        return response()->json([
            'message' => 'Login successful.',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ], 200);
    }

    /**
     * Revoke current access token (logout).
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully.',
        ], 200);
    }
}
