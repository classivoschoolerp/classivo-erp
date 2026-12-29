<?php

namespace Classivo\OnlineExams\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A selectable option of a choice-type question. Always reached through its question. */
class QuestionOption extends Model
{
    protected $fillable = ['question_bank_id', 'option_text', 'is_correct', 'order'];

    protected function casts(): array
    {
        return ['is_correct' => 'boolean', 'order' => 'integer'];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(QuestionBank::class, 'question_bank_id');
    }
}
