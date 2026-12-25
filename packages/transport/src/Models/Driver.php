<?php

namespace Classivo\Transport\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/**
 * Driver. A transport driver with licence + contact detail; photo and licence
 * document are stored as file paths. Tenant + branch scoped, soft-deleting.
 */
class Driver extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'school_id',
        'branch_id',
        'name',
        'phone',
        'alternate_phone',
        'license_number',
        'license_expiry',
        'address',
        'blood_group',
        'emergency_contact',
        'salary',
        'joining_date',
        'photo_path',
        'license_document_path',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'license_expiry' => 'date',
            'joining_date' => 'date',
            'salary' => 'decimal:2',
            'status' => 'boolean',
        ];
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function routeVehicles(): HasMany
    {
        return $this->hasMany(RouteVehicle::class);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? Storage::disk(config('transport.disk'))->url($this->photo_path) : null;
    }
}
