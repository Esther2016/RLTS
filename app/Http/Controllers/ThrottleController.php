<?php

namespace App\Http\Controllers;

use App\Models\ApiRequestLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class ThrottleController extends Controller
{
    /**
     * Data for the premium landing page.
     */
    public function landing()
    {
        $oneHourAgo = now()->subHour();

        $blockedLastHour = ApiRequestLog::throttled()
            ->where('created_at', '>=', $oneHourAgo)
            ->count();

        $activeEndpoints = ApiRequestLog::select('endpoint', DB::raw('count(*) as total'))
            ->groupBy('endpoint')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        return view('welcome', compact('blockedLastHour', 'activeEndpoints'));
    }

    /**
     * GET /api/status
     * Public endpoint — uses guest throttle limits.
     */
    public function status(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'API is operational.',
            'version' => '1.0.0',
            'time'    => now()->toDateTimeString(),
        ]);
    }

    /**
     * GET /api/profile
     * Authenticated endpoint — uses role-based throttle limits.
     */
    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'data'    => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
                'role'  => $user->role,
            ],
        ]);
    }

    /**
     * GET /api/admin/dashboard
     * Admin-only endpoint — uses 'sensitive_ops' named limiter.
     */
    public function adminDashboard(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Welcome to the admin dashboard.',
            'stats'   => [
                'users'        => User::count(),
                'api_logs'     => ApiRequestLog::count(),
                'throttled'    => ApiRequestLog::throttled()->count(),
            ],
        ]);
    }

    /**
     * POST /api/bulk
     * Bulk operation endpoint — uses 'bulk_operations' named limiter.
     */
    public function bulk(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items'   => 'required|array|max:100',
            'items.*' => 'string',
        ]);

        return response()->json([
            'success'       => true,
            'message'       => 'Bulk operation accepted.',
            'items_received'=> count($validated['items']),
        ]);
    }

    /**
     * POST /api/auth/login
     * Auth endpoint — uses 'auth_endpoints' named limiter (strict).
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials.',
            ], 401);
        }

        $token = $user->generateApiToken();

        return response()->json([
            'success' => true,
            'message' => 'Login successful.',
            'token'   => $token,
            'user'    => [
                'id'   => $user->id,
                'name' => $user->name,
                'role' => $user->role,
            ],
        ]);
    }

    /**
     * GET /api/reports/generate
     * Reporting endpoint — uses 'reporting' named limiter.
     */
    public function generateReport(Request $request): JsonResponse
    {
        $perPage = min((int) $request->query('per_page', 20), 100);

        $logs = ApiRequestLog::with('user:id,name,role')
            ->latest()
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data'    => $logs,
        ]);
    }

    /**
     * GET /api/admin/throttle-info
     * Returns the current user's throttle configuration.
     */
    public function throttleInfo(Request $request): JsonResponse
    {
        $throttleConfig = config('throttle');
        $user = $request->user();

        if ($user) {
            // Per-user override
            if (isset($throttleConfig['users'][$user->id])) {
                $activeLimit = $throttleConfig['users'][$user->id];
                $limitSource = 'user_override';
            } elseif (isset($throttleConfig['roles'][$user->role])) {
                $activeLimit = $throttleConfig['roles'][$user->role];
                $limitSource = 'role';
            } else {
                $activeLimit = $throttleConfig['default'];
                $limitSource = 'default';
            }
        } else {
            $activeLimit = $throttleConfig['guest'];
            $limitSource = 'guest';
        }

        return response()->json([
            'success'      => true,
            'user_id'      => $user?->id,
            'role'         => $user?->role ?? 'guest',
            'limit_source' => $limitSource,
            'active_limit' => $activeLimit,
            'all_roles'    => $throttleConfig['roles'],
            'named_limiters' => $throttleConfig['named_limiters'],
        ]);
    }

    /**
     * GET /api/admin/abuse-report
     * Returns top IPs/users hitting rate limits.
     */
    public function abuseReport(): JsonResponse
    {
        $topThrottledIps = ApiRequestLog::throttled()
            ->selectRaw('ip_address, COUNT(*) as hits')
            ->groupBy('ip_address')
            ->orderByDesc('hits')
            ->limit(10)
            ->get();

        $topThrottledUsers = ApiRequestLog::throttled()
            ->whereNotNull('user_id')
            ->selectRaw('user_id, role, COUNT(*) as hits')
            ->groupBy('user_id', 'role')
            ->orderByDesc('hits')
            ->limit(10)
            ->get();

        $recentThrottleEvents = ApiRequestLog::throttled()
            ->with('user:id,name,email,role')
            ->latest()
            ->limit(20)
            ->get();

        return response()->json([
            'success'               => true,
            'top_throttled_ips'     => $topThrottledIps,
            'top_throttled_users'   => $topThrottledUsers,
            'recent_throttle_events'=> $recentThrottleEvents,
        ]);
    }
}
