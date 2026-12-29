<?php

namespace Classivo\OnlineExams\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToSession;
use Classivo\Core\Concerns\BelongsToTenant;
use Classivo\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** One student's sitting of an online exam: timestamps, graded score and tallies, rank, publish gate. */
class OnlineExamAttempt extends Model
{
    use BelongsToBranch, BelongsToSession, BelongsToTenant, SoftDeletes;

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_AUTO_SUBMITTED = 'auto_submitted';

    protected $fillable = [
        'school_id', 'branch_id', 'session_id', 'online_exam_id', 'student_id', 'started_at', 'submitted_at',
        'score', 'total_marks', 'correct_count', 'wrong_count', 'unanswered_count', 'status', 'is_passed',
        'needs_review', 'rank', 'published',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'score' => 'decimal:2',
            'total_marks' => 'decimal:2',
            'correct_count' => 'integer',
            'wrong_count' => 'integer',
            'unanswered_count' => 'integer',
            'is_passed' => 'boolean',
            'needs_review' => 'boolean',
            'rank' => 'integer',
            'published' => 'boolean',
        ];
    }

    public function onlineExam(): BelongsTo
    {
        return $this->belongsTo(OnlineExam::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(OnlineExamAnswer::class);
    }

    public function isSubmitted(): bool
    {
        return in_array($this->status, [self::STATUS_SUBMITTED, self::STATUS_AUTO_SUBMITTED], true);
    }

    /** Percentage of the exam total, 2dp (0 when the total is zero). */
    public function percentage(): float
    {
        $total = (float) $this->total_marks;

        return $total <= 0 ? 0.0 : round(max(0, (float) $this->score) / $total * 100, 2);
    }
}
