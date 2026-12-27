<?php

namespace Classivo\Hostel\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * HostelRoom: a numbered room with a bed capacity and per-bed cost. Occupancy is derived
 * from its active allocations; capacity is enforced by HostelAllocationService.
 * Tenant + branch scoped, soft-deleting.
 */
class HostelRoom extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'school_id', 'branch_id', 'hostel_id', 'room_type_id', 'room_no', 'capacity',
        'floor', 'cost_per_bed', 'description', 'status',
    ];

    protected function casts(): array
    {
        return ['capacity' => 'integer', 'cost_per_bed' => 'decimal:2', 'status' => 'boolean'];
    }

    public function hostel(): BelongsTo
    {
        return $this->belongsTo(Hostel::class);
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(HostelAllocation::class, 'room_id');
    }

    /** Beds taken by active allocations; $excludeStudentId ignores that student's own row. */
    public function occupiedBeds(?int $excludeStudentId = null): int
    {
        return (int) $this->allocations()
            ->where('status', 'active')
            ->when($excludeStudentId, fn ($q) => $q->where('student_id', '!=', $excludeStudentId))
            ->count();
    }

    public function availableBeds(?int $excludeStudentId = null): int
    {
        return max(0, (int) $this->capacity - $this->occupiedBeds($excludeStudentId));
    }

    public function hasFreeBed(?int $excludeStudentId = null): bool
    {
        return $this->availableBeds($excludeStudentId) > 0;
    }
}
