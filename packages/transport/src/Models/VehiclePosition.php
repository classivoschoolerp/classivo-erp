<?php

namespace Classivo\Transport\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One GPS fix reported for a vehicle. Tenant + branch scoped.
 */
class VehiclePosition extends Model
{
    use BelongsToBranch, BelongsToTenant;

    protected $fillable = [
        'school_id',
        'branch_id',
        'vehicle_id',
        'latitude',
        'longitude',
        'speed_kmph',
        'heading',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'speed_kmph' => 'float',
            'heading' => 'float',
            'recorded_at' => 'datetime',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
