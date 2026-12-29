<?php

namespace Classivo\OnlineExams\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToSession;
use Classivo\Core\Concerns\BelongsToTenant;
use Classivo\Core\Models\SchoolClass;
use Classivo\Core\Models\Section;
use Classivo\Core\Models\Subject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A computer-based test, separate from the offline exams module. Carries the
 * availability window, duration, marks and CBT toggles. `status` opens the exam to
 * students; `is_published` publishes the attempt results.
 */
class OnlineExam extends Model
{
    use BelongsToBranch, BelongsToSession, BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'school_id', 'branch_id', 'session_id', 'class_id', 'section_id', 'subject_id', 'title', 'instructions',
        'start_at', 'end_at', 'duration_minutes', 'total_marks', 'pass_marks', 'attempts_allowed', 'selection_mode',
        'negative_marking', 'shuffle_questions', 'shuffle_options', 'show_result_immediately', 'show_correct_answers',
        'exam_fee', 'is_published', 'status',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'duration_minutes' => 'integer',
            'total_marks' => 'decimal:2',
            'pass_marks' => 'decimal:2',
            'attempts_allowed' => 'integer',
            'negative_marking' => 'boolean',
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'show_result_immediately' => 'boolean',
            'show_correct_answers' => 'boolean',
            'exam_fee' => 'decimal:2',
            'is_published' => 'boolean',
            'status' => 'boolean',
        ];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function examQuestions(): HasMany
    {
        return $this->hasMany(OnlineExamQuestion::class)->orderBy('order');
    }

    /** The attached bank questions with the per-exam pivot (marks, order). */
    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(QuestionBank::class, 'online_exam_questions')
            ->withPivot(['marks', 'order'])
            ->withTimestamps()
            ->orderByPivot('order');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(OnlineExamAttempt::class);
    }

    public function requiresFee(): bool
    {
        return (float) ($this->exam_fee ?? 0) > 0;
    }

    /** Now falls inside [start_at, end_at] (open ends count as available). */
    public function isWithinWindow(): bool
    {
        $now = now();

        if ($this->start_at && $now->lt($this->start_at)) {
            return false;
        }

        return ! ($this->end_at && $now->gt($this->end_at));
    }
}
