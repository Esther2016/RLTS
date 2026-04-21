use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\Request;

public function boot()
{
    RateLimiter::for('login', function (Request $request) {
        return Limit::perMinute(5)->by($request->ip());
    });

    RateLimiter::for('contact', function (Request $request) {
        return Limit::perMinute(3)->by($request->ip());
    });

    RateLimiter::for('booking', function (Request $request) {
        return Limit::perMinute(5)->by($request->ip());
    });
}