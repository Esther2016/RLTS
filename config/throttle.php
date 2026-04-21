<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Rate Limits (requests per minute)
    |--------------------------------------------------------------------------
    |
    | These defaults apply when no specific role or user override is found.
    |
    */

    'default' => [
        'max_attempts' => 60,
        'decay_minutes' => 1,
    ],

    /*
    |--------------------------------------------------------------------------
    | Guest (Unauthenticated) Limits
    |--------------------------------------------------------------------------
    */

    'guest' => [
        'max_attempts' => 30,
        'decay_minutes' => 1,
    ],

    /*
    |--------------------------------------------------------------------------
    | Role-Based Rate Limits
    |--------------------------------------------------------------------------
    |
    | Define rate limits per role. Roles: admin, manager, user, readonly, api.
    | 'max_attempts' = maximum requests allowed within 'decay_minutes'.
    |
    */

    'roles' => [
        'admin' => [
            'max_attempts' => 1000,
            'decay_minutes' => 1,
        ],
        'manager' => [
            'max_attempts' => 300,
            'decay_minutes' => 1,
        ],
        'user' => [
            'max_attempts' => 60,
            'decay_minutes' => 1,
        ],
        'readonly' => [
            'max_attempts' => 20,
            'decay_minutes' => 1,
        ],
        'api' => [
            'max_attempts' => 500,
            'decay_minutes' => 1,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Per-User Overrides
    |--------------------------------------------------------------------------
    |
    | Override limits for specific users by their user ID.
    | These take priority over role-based limits.
    |
    */

    'users' => [
        // Example: User ID 1 (superadmin) has unlimited access
        // 1 => [
        //     'max_attempts' => 9999,
        //     'decay_minutes' => 1,
        // ],
        //
        // Example: User ID 42 is heavily rate-limited (suspected abuse)
        // 42 => [
        //     'max_attempts' => 5,
        //     'decay_minutes' => 1,
        // ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Route-Group Specific Limits
    |--------------------------------------------------------------------------
    |
    | You can define named limiter groups and attach them to specific route groups.
    | Usage in routes: ->middleware('throttle:sensitive_ops')
    |
    */

    'named_limiters' => [
        'sensitive_ops' => [
            'max_attempts' => 5,
            'decay_minutes' => 1,
        ],
        'auth_endpoints' => [
            'max_attempts' => 10,
            'decay_minutes' => 1,
        ],
        'reporting' => [
            'max_attempts' => 20,
            'decay_minutes' => 1,
        ],
        'bulk_operations' => [
            'max_attempts' => 10,
            'decay_minutes' => 5,
        ],
    ],

];
