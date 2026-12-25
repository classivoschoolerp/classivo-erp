<?php

namespace Classivo\Transport\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Route . A named transport route; stoppages attach via the
 * `route_stoppages` pivot (with per-route pickup time + fare) and vehicles via
 * `route_vehicles`. Tenant + branch scoped, soft-deleting.
 */
class Route extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'school_id',
        'branch_id',
        'title',
        'code',
        'start_point',
        'end_point',
        'distance_km',
        'description',
        'default_fare',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'distance_km' => 'decimal:2',
            'default_fare' => 'decimal:2',
            'status' => 'boolean',
        ];
    }

    public function routeStoppages(): HasMany
    {
        return $this->hasMany(RouteStoppage::class)->orderBy('sequence');
    }

    public function stoppages(): BelongsToMany
    {
        return $this->belongsToMany(Stoppage::class, 'route_stoppages')
            ->withPivot(['pickup_time', 'drop_time', 'fare', 'sequence', 'status'])
            ->withTimestamps();
    }

    public function routeVehicles(): HasMany
    {
        return $this->hasMany(RouteVehicle::class);
    }

    public function vehicles(): BelongsToMany
    {
        return $this->belongsToMany(Vehicle::class, 'route_vehicles')
            ->withPivot(['driver_id', 'shift', 'status'])
            ->withTimestamps();
    }

    public function studentTransports(): HasMany
    {
        return $this->hasMany(StudentTransport::class);
    }
}
