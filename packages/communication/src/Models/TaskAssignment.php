<?php

namespace Classivo\Communication\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Classivo\Hr\Models\Staff;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** One staff member's share of a {@see Task}, with its own status. */
class TaskAssignment extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    public const STATUSES = ['assigned', 'in_progress', 'submitted', 'completed'];

    public const STATUS_COLORS = ['assigned' => 'gray', 'in_progress' => 'warning', 'submitted' => 'info', 'completed' => 'success'];

    protected $fillable = ['school_id', 'branch_id', 'task_id', 'staff_id', 'status', 'completed_at', 'remarks'];

    /** Database defaults mirrored on the model, so a freshly created instance already carries them. */
    protected $attributes = ['status' => 'assigned'];

    protected function casts(): array
    {
        return ['completed_at' => 'datetime'];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    /** Move this assignment and roll the parent task's status up. */
    public function updateStatus(string $status, ?string $remarks = null): self
    {
        $this->status = $status;

        if ($remarks !== null) {
            $this->remarks = $remarks;
        }

        $this->completed_at = $status === 'completed' ? ($this->completed_at ?? now()) : null;
        $this->save();

        $this->task?->syncStatusFromAssignments();

        return $this;
    }

    public function markDone(?string $remarks = null): self
    {
        return $this->updateStatus('completed', $remarks);
    }
}
