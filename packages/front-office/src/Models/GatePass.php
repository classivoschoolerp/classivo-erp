<?php

namespace Classivo\FrontOffice\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Classivo\FrontOffice\Support\FrontOffice;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * GatePass: a student early-exit pass moving pending -> out -> returned (or rejected).
 * Tenant + branch scoped, soft-deleting.
 */
class GatePass extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    public const STATUSES = ['pending', 'out', 'returned', 'rejected'];

    public const STATUS_COLORS = [
        'pending' => 'warning',
        'out' => 'info',
        'returned' => 'success',
        'rejected' => 'danger',
    ];

    protected $fillable = [
        'school_id', 'branch_id', 'pass_no', 'student_id', 'reason', 'date', 'out_time',
        'expected_return_time', 'approved_by', 'guardian_name', 'guardian_phone', 'status', 'returned_at',
    ];

    protected function casts(): array
    {
        return ['date' => 'date', 'returned_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (GatePass $pass): void {
            if (blank($pass->pass_no)) {
                $pass->pass_no = static::nextPassNo();
            }
            if (blank($pass->status)) {
                $pass->status = 'pending';
            }
        });
    }

    public static function nextPassNo(): string
    {
        $seq = (int) static::withTrashed()->withoutGlobalScopes()->max('id') + 1;

        return 'FO-GP-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /** Stamp the pass out (the student leaves). Only a pending pass can be generated. */
    public function generate(): self
    {
        if ($this->status === 'pending') {
            $this->status = 'out';
            if (blank($this->out_time)) {
                $this->out_time = now()->format('H:i');
            }
            $this->save();
        }

        return $this;
    }

    /** Refuse a pending pass. Once the student is out, use {@see markReturned()}. */
    public function reject(): self
    {
        if ($this->status === 'pending') {
            $this->status = 'rejected';
            $this->save();
        }

        return $this;
    }

    public function markReturned(): self
    {
        if ($this->status === 'out') {
            $this->status = 'returned';
            $this->returned_at = now();
            $this->save();
        }

        return $this;
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(FrontOffice::studentModel());
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(FrontOffice::staffModel(), 'approved_by');
    }
}
