<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class CustomThrottle
{
    /**
     * The rate limiter instance.
     */
    protected RateLimiter $limiter;

    public function __construct(RateLimiter $limiter)
    {
        $this->limiter = $limiter;
    }

    /**
     * Handle an incoming request.
     *
     * @param  string  $limiterName  Named limiter from config/throttle.php (optional)
     */
    public function handle(Request $request, Closure $next, string $limiterName = 'default'): Response
    {
        $config = $this->resolveLimitConfig($request, $limiterName);

        $key    = $this->resolveKey($request, $limiterName);
        $maxAttempts = $config['max_attempts'];
        $decaySeconds = $config['decay_minutes'] * 60;

        if ($this->limiter->tooManyAttempts($key, $maxAttempts)) {
            $retryAfter = $this->limiter->availableIn($key);

            Log::warning('Rate limit exceeded', [
                'key'        => $key,
                'ip'         => $request->ip(),
                'user_id'    => $request->user()?->id,
                'role'       => $request->user()?->role ?? 'guest',
                'path'       => $request->path(),
                'limiter'    => $limiterName,
            ]);

            return $this->buildThrottleResponse($retryAfter, $maxAttempts);
        }

        $this->limiter->hit($key, $decaySeconds);

        $response = $next($request);

        return $this->addRateLimitHeaders(
            $response,
            $maxAttempts,
            $this->limiter->remaining($key, $maxAttempts),
            $this->limiter->availableIn($key)
        );
    }

    /**
     * Resolve the appropriate limit config for this request.
     */
    protected function resolveLimitConfig(Request $request, string $limiterName): array
    {
        $throttleConfig = config('throttle');

        // 1. Named limiter (e.g. 'sensitive_ops', 'auth_endpoints')
        if ($limiterName !== 'default' && isset($throttleConfig['named_limiters'][$limiterName])) {
            return $throttleConfig['named_limiters'][$limiterName];
        }

        $user = $request->user();

        if (!$user) {
            // 2. Guest limits
            return $throttleConfig['guest'];
        }

        // 3. Per-user override (highest priority for authenticated)
        if (isset($throttleConfig['users'][$user->id])) {
            return $throttleConfig['users'][$user->id];
        }

        // 4. Role-based limit
        $role = $user->role ?? 'user';
        if (isset($throttleConfig['roles'][$role])) {
            return $throttleConfig['roles'][$role];
        }

        // 5. Fallback default
        return $throttleConfig['default'];
    }

    /**
     * Generate a unique cache key per user/IP and limiter group.
     */
    protected function resolveKey(Request $request, string $limiterName): string
    {
        $user = $request->user();

        $identifier = $user
            ? 'user:' . $user->id
            : 'ip:' . $request->ip();

        return sha1($identifier . '|' . $limiterName);
    }

    /**
     * Build the 429 Too Many Requests response with Retry-After header.
     */
    protected function buildThrottleResponse(int $retryAfter, int $maxAttempts): Response
    {
        return response()->json([
            'success'     => false,
            'message'     => 'Too many requests. Please slow down.',
            'retry_after' => $retryAfter,
            'retry_after_human' => $this->humanRetryAfter($retryAfter),
            'limit'       => $maxAttempts,
        ], Response::HTTP_TOO_MANY_REQUESTS, [
            'Retry-After'           => $retryAfter,
            'X-RateLimit-Limit'     => $maxAttempts,
            'X-RateLimit-Remaining' => 0,
        ]);
    }

    /**
     * Add rate limit headers to successful responses.
     */
    protected function addRateLimitHeaders(
        Response $response,
        int $maxAttempts,
        int $remaining,
        int $retryAfter
    ): Response {
        $response->headers->add([
            'X-RateLimit-Limit'     => $maxAttempts,
            'X-RateLimit-Remaining' => max(0, $remaining),
            'X-RateLimit-Reset'     => now()->addSeconds($retryAfter)->timestamp,
        ]);

        return $response;
    }

    /**
     * Format retry-after seconds into a human friendly string.
     */
    protected function humanRetryAfter(int $seconds): string
    {
        if ($seconds < 60) {
            return "{$seconds} second(s)";
        }
        $minutes = (int) ceil($seconds / 60);
        return "{$minutes} minute(s)";
    }
}
