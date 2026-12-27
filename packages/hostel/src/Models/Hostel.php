<?php

namespace Classivo\Hostel\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Hostel: a boys / girls / combined / staff hostel with a warden and intake capacity.
 * Rooms live in `hostel_rooms`, occupancy in `hostel_allocations`. Tenant + branch
 * scoped, soft-deleting.
 */
class Hostel extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    public const TYPES = ['boys', 'girls', 'combined', 'staff'];

    protected $fillable = [
        'school_id', 'branch_id', 'name', 'type', 'address', 'intake_capacity',
        'warden_name', 'warden_contact', 'description', 'image_path', 'status',
    ];

    protected function casts(): array
    {
        return ['intake_capacity' => 'integer', 'status' => 'boolean'];
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(HostelRoom::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(HostelAllocation::class);
    }

    /** Total beds across this hostel's rooms. */
    public function totalBeds(): int
    {
        return (int) $this->rooms()->sum('capacity');
    }

    /** Beds taken by active allocations. */
    public function occupiedBeds(): int
    {
        return (int) $this->allocations()->where('status', 'active')->count();
    }

    public function availableBeds(): int
    {
        return max(0, $this->totalBeds() - $this->occupiedBeds());
    }
}
