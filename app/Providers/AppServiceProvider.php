<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureRateLimiters();
    }

    /**
     * Register named Laravel rate limiters (used by the built-in throttle middleware
     * as a fallback / complement alongside our CustomThrottle middleware).
     */
    protected function configureRateLimiters(): void
    {
        $namedLimiters = config('throttle.named_limiters', []);

        foreach ($namedLimiters as $name => $config) {
            RateLimiter::for($name, function (Request $request) use ($config) {
                return Limit::perMinutes(
                    $config['decay_minutes'],
                    $config['max_attempts']
                )->by(
                    $request->user()?->id ?? $request->ip()
                );
            });
        }

        // Default API rate limiter — role-aware
        RateLimiter::for('api', function (Request $request) {
            $throttleConfig = config('throttle');
            $user = $request->user();

            if (!$user) {
                $cfg = $throttleConfig['guest'];
            } elseif (isset($throttleConfig['users'][$user->id])) {
                $cfg = $throttleConfig['users'][$user->id];
            } elseif (isset($throttleConfig['roles'][$user->role])) {
                $cfg = $throttleConfig['roles'][$user->role];
            } else {
                $cfg = $throttleConfig['default'];
            }

            return Limit::perMinutes($cfg['decay_minutes'], $cfg['max_attempts'])
                ->by($user?->id ?? $request->ip());
        });
    }
}
