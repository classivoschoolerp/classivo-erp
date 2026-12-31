<?php

namespace Classivo\Communication\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToSession;
use Classivo\Core\Concerns\BelongsToTenant;
use Classivo\Hr\Models\Staff;
use Classivo\Students\Models\Student;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A parent's request to meet a teacher about one student; the teacher confirms or declines. */
class ParentTeacherMeeting extends Model
{
    use BelongsToBranch, BelongsToSession, BelongsToTenant, SoftDeletes;

    public const STATUSES = ['requested', 'confirmed', 'declined'];

    public const STATUS_COLORS = ['requested' => 'warning', 'confirmed' => 'success', 'declined' => 'danger'];

    protected $fillable = [
        'school_id', 'branch_id', 'session_id', 'staff_id', 'student_id', 'requested_by', 'scheduled_at', 'note',
        'status', 'response_note', 'responded_by', 'responded_at',
    ];

    /** Database defaults mirrored on the model, so a freshly created instance already carries them. */
    protected $attributes = ['status' => 'requested'];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'responded_at' => 'datetime'];
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(config('classivo.user_model'), 'requested_by');
    }

    public function responder(): BelongsTo
    {
        return $this->belongsTo(config('classivo.user_model'), 'responded_by');
    }

    /** Confirm, optionally proposing a different time. */
    public function confirm(?int $responderId = null, ?string $note = null, DateTimeInterface|string|null $scheduledAt = null): void
    {
        $attributes = [
            'status' => 'confirmed',
            'response_note' => $note,
            'responded_by' => $responderId,
            'responded_at' => now(),
        ];

        if ($scheduledAt !== null) {
            $attributes['scheduled_at'] = $scheduledAt;
        }

        $this->update($attributes);
    }

    public function decline(?int $responderId = null, ?string $note = null): void
    {
        $this->update([
            'status' => 'declined',
            'response_note' => $note,
            'responded_by' => $responderId,
            'responded_at' => now(),
        ]);
    }
}
