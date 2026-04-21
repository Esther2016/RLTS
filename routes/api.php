<?php

use App\Http\Controllers\ThrottleController;
use App\Http\Middleware\CustomThrottle;
use App\Http\Middleware\LogApiRequests;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — Role-Based & Named Throttle Groups
|--------------------------------------------------------------------------
|
| Throttle middleware signature: CustomThrottle:<limiter_name>
|   'default'         → resolves limit per user role or guest automatically
|   'sensitive_ops'   → 5  req/min  (admin dashboard, dangerous ops)
|   'auth_endpoints'  → 10 req/min  (brute-force protection on login)
|   'reporting'       → 20 req/min  (report generation)
|   'bulk_operations' → 10 req per 5 min (heavy batch work)
|
| Auth:  api.auth middleware validates Bearer token from the users table.
|
*/

// -----------------------------------------------------------------------
// Public — guest rate limits apply
// -----------------------------------------------------------------------
Route::middleware([LogApiRequests::class, CustomThrottle::class . ':default'])
    ->group(function () {
        Route::get('/status', [ThrottleController::class, 'status']);
    });

// -----------------------------------------------------------------------
// Auth endpoints — strict 10 req/min (brute-force protection)
// -----------------------------------------------------------------------
Route::middleware([LogApiRequests::class, CustomThrottle::class . ':auth_endpoints'])
    ->prefix('auth')
    ->group(function () {
        Route::post('/login', [ThrottleController::class, 'login']);
    });

// -----------------------------------------------------------------------
// Authenticated — role-based limits resolved automatically per user
// -----------------------------------------------------------------------
Route::middleware(['api.auth', LogApiRequests::class, CustomThrottle::class . ':default'])
    ->group(function () {
        Route::get('/profile',       [ThrottleController::class, 'profile']);
        Route::get('/throttle-info', [ThrottleController::class, 'throttleInfo']);
    });

// -----------------------------------------------------------------------
// Reporting — 20 req/min
// -----------------------------------------------------------------------
Route::middleware(['api.auth', LogApiRequests::class, CustomThrottle::class . ':reporting'])
    ->prefix('reports')
    ->group(function () {
        Route::get('/generate', [ThrottleController::class, 'generateReport']);
    });

// -----------------------------------------------------------------------
// Bulk operations — 10 req per 5 min
// -----------------------------------------------------------------------
Route::middleware(['api.auth', LogApiRequests::class, CustomThrottle::class . ':bulk_operations'])
    ->prefix('bulk')
    ->group(function () {
        Route::post('/', [ThrottleController::class, 'bulk']);
    });

// -----------------------------------------------------------------------
// Admin — sensitive_ops limit (5 req/min)
// -----------------------------------------------------------------------
Route::middleware(['api.auth', LogApiRequests::class, CustomThrottle::class . ':sensitive_ops'])
    ->prefix('admin')
    ->group(function () {
        Route::get('/dashboard',    [ThrottleController::class, 'adminDashboard']);
        Route::get('/abuse-report', [ThrottleController::class, 'abuseReport']);
    });
