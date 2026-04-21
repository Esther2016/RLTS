<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiRequestLog extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'role',
        'ip_address',
        'method',
        'endpoint',
        'status_code',
        'response_time_ms',
        'was_throttled',
        'limiter_group',
        'user_agent',
    ];

    /**
     * Attribute casts.
     */
    protected $casts = [
        'was_throttled' => 'boolean',
    ];

    /**
     * Relationship: belongs to a User (nullable for guests).
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope: only throttled requests.
     */
    public function scopeThrottled($query)
    {
        return $query->where('was_throttled', true);
    }

    /**
     * Scope: filter by role.
     */
    public function scopeForRole($query, string $role)
    {
        return $query->where('role', $role);
    }

    /**
     * Scope: filter by user ID.
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }
}
