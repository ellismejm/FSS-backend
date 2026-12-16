<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $isActive = $user instanceof User
            ? (bool) User::query()->whereKey($user->getKey())->value('is_active')
            : true;

        if ($user && ! $isActive) {
            $isApiRequest = $request->expectsJson() || $request->is('api/*');

            if ($isApiRequest) {
                $token = $user->currentAccessToken();
                if ($token && method_exists($token, 'delete')) {
                    $token->delete();
                }

                return response()->json([
                    'message' => 'This account has been deactivated. Contact your system administrator.',
                ], 403);
            }

            Auth::guard('web')->logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return redirect()->route('login')->withErrors([
                'email' => 'This account has been deactivated. Contact your system administrator.',
            ]);
        }

        return $next($request);
    }
}
