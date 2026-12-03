<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\TransientToken;
use Symfony\Component\HttpFoundation\Response;

class EnsureSessionActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user) {
            if (! $user->is_active) {
                $token = $user->currentAccessToken();
                if ($token && ! ($token instanceof TransientToken)) {
                    $token->delete();
                }

                return response()->json([
                    'success' => false,
                    'message' => 'Account has been deactivated.',
                ], 403);
            }

            $timeoutMinutes = (int) (config('sanctum.expiration') ?: 120);
            if ($user->last_active_at && $user->last_active_at->diffInMinutes(now()) > $timeoutMinutes) {
                $token = $user->currentAccessToken();
                if ($token && ! ($token instanceof TransientToken)) {
                    $token->delete();
                }

                return response()->json([
                    'success' => false,
                    'message' => 'Session expired due to inactivity. Please sign in again.',
                    'code' => 'SESSION_TIMEOUT',
                ], 401);
            }

            $user->forceFill(['last_active_at' => now()])->saveQuietly();
        }

        return $next($request);
    }
}
