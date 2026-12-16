<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);
        $user = User::query()->where('email', mb_strtolower($credentials['email']))->first();

        if (! $user || ! $user->is_active || ! Hash::check($credentials['password'], $user->password)) {
            $auditLogger->record(
                'auth.api_login.failed',
                'authentication',
                null,
                'Failed mobile API sign-in attempt.',
                metadata: ['channel' => 'api', 'attempted_email' => mb_strtolower($credentials['email'])],
            );

            return response()->json(['message' => 'The provided credentials are incorrect.'], 401);
        }

        if (! in_array($user->role, User::ROLES, true)) {
            $auditLogger->record(
                'auth.api_login.denied',
                'user',
                (string) $user->id,
                'An account with an unsupported role attempted mobile API sign-in.',
                $user,
                ['channel' => 'api', 'role' => $user->role],
            );

            return response()->json(['message' => 'This account role is not permitted to use the mobile app.'], 403);
        }

        return DB::transaction(function () use ($user, $auditLogger): JsonResponse {
            $user->forceFill(['last_login_at' => now(), 'last_login_channel' => 'api'])->save();
            $abilities = ['schedules:read', 'fields:read'];
            if ($user->canUpdateFieldActivities()) {
                $abilities[] = 'fields:activity';
            }
            if ($user->canCreateFields()) {
                $abilities[] = 'fields:write';
            }
            $token = $user->createToken('mobile-app', $abilities)->plainTextToken;
            $auditLogger->record(
                'auth.api_login.succeeded',
                'user',
                (string) $user->id,
                'Signed in to the mobile API.',
                $user,
                ['channel' => 'api', 'role' => $user->role],
            );

            return response()->json([
                'token' => $token,
                'user' => ['id' => $user->id, 'name' => $user->name, 'role' => $user->role],
            ]);
        });
    }

    public function logout(Request $request, AuditLogger $auditLogger): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        DB::transaction(function () use ($user, $auditLogger): void {
            $auditLogger->record(
                'auth.api_logout',
                'user',
                (string) $user->id,
                'Signed out of the mobile API.',
                $user,
                ['channel' => 'api'],
            );
            $user->currentAccessToken()->delete();
        });

        return response()->noContent();
    }
}
