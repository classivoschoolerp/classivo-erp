<?php

namespace Classivo\Communication\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Classivo\Hr\Models\Staff;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A complaint register entry with a small open / in progress / resolved / dismissed / closed workflow. */
class Complaint extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    public const STATUS_OPEN = 'open';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUS_CLOSED = 'closed';

    public const STATUS_DISMISSED = 'dismissed';

    public const STATUSES = [
        self::STATUS_OPEN, self::STATUS_IN_PROGRESS, self::STATUS_RESOLVED, self::STATUS_DISMISSED, self::STATUS_CLOSED,
    ];

    public const STATUS_COLORS = [
        self::STATUS_OPEN => 'danger',
        self::STATUS_IN_PROGRESS => 'warning',
        self::STATUS_RESOLVED => 'success',
        self::STATUS_DISMISSED => 'gray',
        self::STATUS_CLOSED => 'gray',
    ];

    public const OPEN_STATUSES = [self::STATUS_OPEN, self::STATUS_IN_PROGRESS];

    protected $fillable = [
        'school_id', 'branch_id', 'complaint_no', 'complaint_type_id', 'source_id', 'complain_by', 'phone', 'date',
        'description', 'action_taken', 'assigned_to', 'resolved_by', 'resolved_at', 'rejection_remark', 'status',
    ];

    /** Database defaults mirrored on the model, so a freshly created instance already carries them. */
    protected $attributes = ['status' => 'open'];

    protected function casts(): array
    {
        return ['date' => 'date', 'resolved_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (Complaint $complaint): void {
            if (blank($complaint->complaint_no)) {
                $complaint->complaint_no = static::nextComplaintNo();
            }
        });
    }

    public static function nextComplaintNo(): string
    {
        $seq = static::withTrashed()->max('id') + 1;

        return 'CMP-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /** @return array<string, string> */
    public static function statusOptions(): array
    {
        $out = [];
        foreach (self::STATUSES as $s) {
            $out[$s] = __('classivo-communication::communication.complaint_status.'.$s);
        }

        return $out;
    }

    /** Assign to a staff member; an `open` complaint moves to `in_progress`. */
    public function assignTo(?int $staffId): self
    {
        $this->assigned_to = $staffId;

        if ($this->status === self::STATUS_OPEN) {
            $this->status = self::STATUS_IN_PROGRESS;
        }

        $this->save();

        return $this;
    }

    public function resolve(?string $actionTaken = null, ?int $resolverId = null): self
    {
        if ($actionTaken !== null) {
            $this->action_taken = $actionTaken;
        }

        $this->status = self::STATUS_RESOLVED;
        $this->resolved_by = $resolverId;
        $this->resolved_at = now();
        $this->rejection_remark = null;
        $this->save();

        return $this;
    }

    public function dismiss(string $remark, ?int $resolverId = null): self
    {
        $this->status = self::STATUS_DISMISSED;
        $this->rejection_remark = $remark;
        $this->resolved_by = $resolverId;
        $this->resolved_at = now();
        $this->save();

        return $this;
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(ComplaintType::class, 'complaint_type_id');
    }

    public function assignedStaff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'assigned_to');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(config('classivo.user_model'), 'resolved_by');
    }
}
