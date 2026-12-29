<?php

namespace Classivo\OnlineExams\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One question's response inside an attempt: chosen option id(s) and/or free text, plus
 * the grading outcome (is_correct, marks_awarded) and a needs_review flag for
 * descriptive answers awaiting manual grading. Child of the attempt (cascades).
 */
class OnlineExamAnswer extends Model
{
    protected $fillable = [
        'online_exam_attempt_id', 'question_bank_id', 'selected_options', 'answer_text',
        'is_marked_for_review', 'is_correct', 'marks_awarded', 'needs_review',
    ];

    protected function casts(): array
    {
        return [
            'selected_options' => 'array',
            'is_marked_for_review' => 'boolean',
            'is_correct' => 'boolean',
            'marks_awarded' => 'decimal:2',
            'needs_review' => 'boolean',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(OnlineExamAttempt::class, 'online_exam_attempt_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(QuestionBank::class, 'question_bank_id');
    }
}
