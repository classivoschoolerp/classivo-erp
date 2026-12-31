<?php

namespace Classivo\Communication\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Classivo\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/** One student's response to one {@see Homework}: pending, submitted, late, evaluated. */
class HomeworkSubmission extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    public const STATUSES = ['pending', 'submitted', 'late', 'evaluated'];

    /** Statuses that lock a submission against re-submission. */
    public const LOCKED_STATUSES = ['submitted', 'late', 'evaluated'];

    public const STATUS_COLORS = [
        'pending' => 'gray',
        'submitted' => 'info',
        'late' => 'warning',
        'evaluated' => 'success',
    ];

    protected $fillable = [
        'school_id', 'branch_id', 'homework_id', 'student_id', 'submitted_at', 'content', 'status',
        'marks_obtained', 'remarks', 'evaluated_by', 'evaluated_at',
    ];

    /** Database defaults mirrored on the model, so a freshly created instance already carries them. */
    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'evaluated_at' => 'datetime',
            'marks_obtained' => 'decimal:2',
        ];
    }

    public function homework(): BelongsTo
    {
        return $this->belongsTo(Homework::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(config('classivo.user_model'), 'evaluated_by');
    }

    public function isSubmitted(): bool
    {
        return $this->status !== 'pending';
    }

    public function isLockedForResubmission(): bool
    {
        return in_array($this->status, static::LOCKED_STATUSES, true) && $this->submitted_at !== null;
    }

    /** Record the student's work; it becomes `late` when handed in after the due date. */
    public function submit(?string $content = null, mixed $submittedAt = null): void
    {
        $submittedAt = $submittedAt ? Carbon::parse($submittedAt) : now();

        $this->update([
            'content' => $content ?? $this->content,
            'submitted_at' => $submittedAt,
            'status' => static::isAfterDue($submittedAt, $this->homework?->submission_date) ? 'late' : 'submitted',
        ]);
    }

    /** Mark it evaluated with marks and remarks. */
    public function evaluate(mixed $marks, ?string $remarks = null, ?int $evaluatorId = null): void
    {
        $this->update([
            'marks_obtained' => ($marks === null || $marks === '') ? null : $marks,
            'remarks' => $remarks,
            'status' => 'evaluated',
            'evaluated_by' => $evaluatorId ?? auth()->id(),
            'evaluated_at' => now(),
        ]);
    }

    public function wasLate(): ?bool
    {
        return $this->submitted_at === null
            ? null
            : static::isAfterDue($this->submitted_at, $this->homework?->submission_date);
    }

    protected static function isAfterDue(mixed $submittedAt, mixed $due): bool
    {
        if ($due === null) {
            return false;
        }

        return Carbon::parse($submittedAt)->gt(Carbon::parse($due)->endOfDay());
    }
}
