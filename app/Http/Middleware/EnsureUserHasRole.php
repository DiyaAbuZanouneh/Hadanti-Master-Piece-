<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user && $user->status !== 'active') {
            $user->tokens()->delete();

            return response()->json([
                'message' => 'This account is not active',
            ], 401);
        }

        // Same for a teacher the owner deactivated while she still holds a token
        if ($user && $user->role === 'teacher' && $user->teacher?->status !== 'active') {
            $user->tokens()->delete();

            return response()->json([
                'message' => 'This account is not active',
            ], 401);
        }

        if (! $user || ! in_array($user->role, $roles, true)) {
            return response()->json([
                'message' => 'Forbidden',
            ], 403);
        }

        return $next($request);
    }
}
