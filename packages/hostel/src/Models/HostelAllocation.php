<?php

namespace Classivo\Hostel\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Classivo\Hostel\Support\Hostel as HostelSupport;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * HostelAllocation: a resident student's hostel + room + bed at an agreed fee. Written by
 * HostelAllocationService, which enforces room capacity. Tenant + branch scoped,
 * soft-deleting.
 */
class HostelAllocation extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    public const STATUSES = ['active', 'vacated'];

    protected $fillable = [
        'school_id', 'branch_id', 'student_id', 'hostel_id', 'room_id', 'bed_no',
        'from_date', 'to_date', 'fee', 'status',
    ];

    protected function casts(): array
    {
        return ['from_date' => 'date', 'to_date' => 'date', 'fee' => 'decimal:2'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(HostelSupport::studentModel());
    }

    public function hostel(): BelongsTo
    {
        return $this->belongsTo(Hostel::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(HostelRoom::class, 'room_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
