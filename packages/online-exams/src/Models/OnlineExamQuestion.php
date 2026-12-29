<?php

namespace Classivo\OnlineExams\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pins a bank question onto an online exam with a per-exam marks value and display order. */
class OnlineExamQuestion extends Model
{
    protected $fillable = ['online_exam_id', 'question_bank_id', 'marks', 'order'];

    protected function casts(): array
    {
        return ['marks' => 'decimal:2', 'order' => 'integer'];
    }

    public function onlineExam(): BelongsTo
    {
        return $this->belongsTo(OnlineExam::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(QuestionBank::class, 'question_bank_id');
    }
}
