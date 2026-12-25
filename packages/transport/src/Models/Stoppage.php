<?php

namespace Classivo\Transport\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Stoppage / pickup point . A boarding point that can belong to many routes
 * (per-route pickup time + fare on the `route_stoppages` pivot). Tenant + branch
 * scoped, soft-deleting.
 */
class Stoppage extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'school_id',
        'branch_id',
        'name',
        'latitude',
        'longitude',
        'distance_from_school',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'distance_from_school' => 'decimal:2',
            'status' => 'boolean',
        ];
    }

    public function routeStoppages(): HasMany
    {
        return $this->hasMany(RouteStoppage::class);
    }

    public function routes(): BelongsToMany
    {
        return $this->belongsToMany(Route::class, 'route_stoppages')
            ->withPivot(['pickup_time', 'drop_time', 'fare', 'sequence', 'status'])
            ->withTimestamps();
    }

    public function studentTransports(): HasMany
    {
        return $this->hasMany(StudentTransport::class);
    }
}
