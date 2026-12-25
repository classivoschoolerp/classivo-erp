<?php

namespace Classivo\Transport\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * VehicleMaintenance . A dated
 * service / repair / fuel entry against a vehicle. Tenant + branch scoped,
 * soft-deleting.
 */
class VehicleMaintenance extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    public const TYPES = [
        'service' => 'Service',
        'repair' => 'Repair',
        'fuel' => 'Fuel',
    ];

    protected $fillable = [
        'school_id',
        'branch_id',
        'vehicle_id',
        'date',
        'type',
        'odometer',
        'litres',
        'cost',
        'vendor',
        'next_service_due',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'next_service_due' => 'date',
            'odometer' => 'integer',
            'litres' => 'decimal:2',
            'cost' => 'decimal:2',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
