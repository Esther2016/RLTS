<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiTokenAuth
{
    /**
     * Authenticate requests via Bearer token stored in the users table.
     *
     * Send token as:
     *   Authorization: Bearer <token>
     *   — or —
     *   ?api_token=<token>  (query param fallback)
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $this->resolveToken($request);

        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated. Provide a Bearer token.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $user = User::where('api_token', $token)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired API token.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        // Bind the authenticated user onto the request
        $request->setUserResolver(fn() => $user);
        auth()->setUser($user);

        return $next($request);
    }

    /**
     * Resolve the token from Authorization header or query parameter.
     */
    private function resolveToken(Request $request): ?string
    {
        // Authorization: Bearer <token>
        $header = $request->bearerToken();
        if ($header) {
            return $header;
        }

        // Fallback: ?api_token=<token>
        return $request->query('api_token');
    }
}
