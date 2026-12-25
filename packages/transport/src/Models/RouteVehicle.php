<?php

namespace Classivo\Transport\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Classivo\Transport\Support\TransportDrivers;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * RouteVehicle — the route ↔ vehicle mapping with
 * the assigned driver and shift. Tenant + branch scoped, soft-deleting.
 */
class RouteVehicle extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    public const SHIFTS = [
        'morning' => 'Morning',
        'evening' => 'Evening',
        'both' => 'Both',
    ];

    protected $fillable = [
        'school_id',
        'branch_id',
        'route_id',
        'vehicle_id',
        'driver_id',
        'shift',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'boolean',
        ];
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * The driver this mapping actually puts on the road: its own driver when it
     * names one, else the vehicle's primary driver. Delegates to
     * {@see TransportDrivers} so the Assign-Vehicle-to-Route page and the
     * mobile Transport screen answer from one rule.
     */
    public function assignedDriver(): ?Driver
    {
        return TransportDrivers::forVehicleOnRoute($this->route_id, $this->vehicle, collect([$this]));
    }
}
