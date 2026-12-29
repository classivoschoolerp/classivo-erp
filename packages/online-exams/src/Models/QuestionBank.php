<?php

namespace Classivo\OnlineExams\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToSession;
use Classivo\Core\Concerns\BelongsToTenant;
use Classivo\Core\Models\Subject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One reusable question. The type drives answering and grading:
 *  - option types (mcq_single, mcq_multiple, true_false) grade against options.is_correct;
 *  - text types (fill_blank, numeric) grade against correct_answer;
 *  - subjective types (short_answer, long_answer, matching) wait for manual grading.
 */
class QuestionBank extends Model
{
    use BelongsToBranch, BelongsToSession, BelongsToTenant, SoftDeletes;

    public const TYPES = [
        'mcq_single' => 'Multiple choice (single answer)',
        'mcq_multiple' => 'Multiple response (multiple answers)',
        'true_false' => 'True / False',
        'fill_blank' => 'Fill in the blank',
        'short_answer' => 'Short answer',
        'long_answer' => 'Long answer / Descriptive',
        'matching' => 'Matching',
        'numeric' => 'Numeric',
    ];

    public const OPTION_TYPES = ['mcq_single', 'mcq_multiple', 'true_false'];

    public const TEXT_TYPES = ['fill_blank', 'numeric'];

    public const SUBJECTIVE_TYPES = ['short_answer', 'long_answer', 'matching'];

    /** @return array<string, string> translated type labels */
    public static function typeOptions(): array
    {
        return collect(array_keys(self::TYPES))
            ->mapWithKeys(fn (string $k): array => [$k => __("classivo-online-exams::online-exams.type.{$k}")])
            ->all();
    }

    protected $fillable = [
        'school_id', 'branch_id', 'session_id', 'subject_id', 'question_group_id', 'question_level_id',
        'created_by', 'type', 'question_text', 'correct_answer', 'marks', 'negative_marks', 'explanation', 'status',
    ];

    protected function casts(): array
    {
        return ['marks' => 'decimal:2', 'negative_marks' => 'decimal:2', 'status' => 'boolean'];
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(QuestionGroup::class, 'question_group_id');
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(QuestionLevel::class, 'question_level_id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('order');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(config('classivo.user_model'), 'created_by');
    }

    public function isAutoGradable(): bool
    {
        return ! in_array($this->type, self::SUBJECTIVE_TYPES, true);
    }

    public function isOptionType(): bool
    {
        return in_array($this->type, self::OPTION_TYPES, true);
    }
}
