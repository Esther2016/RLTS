<?php

namespace App\Http\Middleware;

use App\Models\ApiRequestLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogApiRequests
{
    /**
     * Handle an incoming request and log the API usage.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);

        $response = $next($request);

        $responseTimeMs = (int) round((microtime(true) - $startTime) * 1000);
        $wasThrottled   = $response->getStatusCode() === Response::HTTP_TOO_MANY_REQUESTS;

        // Determine limiter group from route middleware (if tagged)
        $limiterGroup = $request->route()?->getAction('throttle') ?? 'default';

        try {
            ApiRequestLog::create([
                'user_id'         => $request->user()?->id,
                'role'            => $request->user()?->role ?? 'guest',
                'ip_address'      => $request->ip(),
                'method'          => $request->method(),
                'endpoint'        => $request->path(),
                'status_code'     => $response->getStatusCode(),
                'response_time_ms'=> $responseTimeMs,
                'was_throttled'   => $wasThrottled,
                'limiter_group'   => is_string($limiterGroup) ? $limiterGroup : 'default',
                'user_agent'      => $request->userAgent(),
            ]);
        } catch (\Throwable $e) {
            // Logging must never break the request cycle
            logger()->error('Failed to log API request: ' . $e->getMessage());
        }

        return $response;
    }
}
