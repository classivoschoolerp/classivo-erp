<?php

namespace Classivo\Communication\Models;

use Classivo\Communication\Events\HomeworkAssigned;
use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToSession;
use Classivo\Core\Concerns\BelongsToTenant;
use Classivo\Core\Models\ClassSection;
use Classivo\Core\Models\SchoolClass;
use Classivo\Core\Models\Subject;
use Classivo\Students\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

/**
 * Graded homework assigned to a class section. Creating it fans out one pending
 * {@see HomeworkSubmission} per active student of the section.
 */
class Homework extends Model
{
    use BelongsToBranch, BelongsToSession, BelongsToTenant, SoftDeletes;

    // "Homework" is uncountable; pin the table so Eloquent does not look for "homework".
    protected $table = 'homeworks';

    public const STATUSES = ['draft', 'published', 'closed'];

    protected $fillable = [
        'school_id', 'branch_id', 'session_id', 'class_id', 'class_section_id', 'subject_id', 'created_by',
        'title', 'description', 'homework_date', 'submission_date', 'max_marks', 'status',
    ];

    /** Database defaults mirrored on the model, so a freshly created instance already carries them. */
    protected $attributes = ['status' => 'published'];

    protected function casts(): array
    {
        return [
            'homework_date' => 'date',
            'submission_date' => 'date',
            'max_marks' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Homework $homework): void {
            if (blank($homework->created_by) && auth()->check()) {
                $homework->created_by = auth()->id();
            }

            if (blank($homework->class_id) && filled($homework->class_section_id)) {
                $homework->class_id = ClassSection::query()->whereKey($homework->class_section_id)->value('class_id');
            }
        });

        static::created(function (Homework $homework): void {
            $homework->syncSubmissions();
            HomeworkAssigned::dispatch($homework);
        });
    }

    /** @return array<string, string> */
    public static function statusOptions(): array
    {
        $out = [];
        foreach (self::STATUSES as $s) {
            $out[$s] = __('classivo-communication::communication.homework_status.'.$s);
        }

        return $out;
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function classSection(): BelongsTo
    {
        return $this->belongsTo(ClassSection::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(config('classivo.user_model'), 'created_by');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(HomeworkSubmission::class);
    }

    /** @return Collection<int, Student> active students of the section */
    public function rosterStudents(): Collection
    {
        return Student::query()
            ->where('class_section_id', $this->class_section_id)
            ->where('status', 'active')
            ->get();
    }

    /** Create the missing pending submissions for the roster. Returns how many were created. */
    public function syncSubmissions(): int
    {
        $existing = $this->submissions()->pluck('student_id')->all();
        $created = 0;

        foreach ($this->rosterStudents() as $student) {
            if (in_array($student->id, $existing, true)) {
                continue;
            }

            $this->submissions()->create([
                'school_id' => $this->school_id,
                'branch_id' => $this->branch_id,
                'student_id' => $student->id,
                'status' => 'pending',
            ]);

            $created++;
        }

        return $created;
    }

    public function maxMarksValue(): ?float
    {
        return $this->max_marks !== null ? (float) $this->max_marks : null;
    }

    /** Validation rules for a marks input against this homework's ceiling. */
    public function marksRules(bool $required = true): array
    {
        $rules = $required ? ['required'] : ['sometimes', 'nullable'];
        $rules[] = 'numeric';
        $rules[] = 'min:0';

        if ($this->maxMarksValue() !== null) {
            $rules[] = 'max:'.$this->maxMarksValue();
        }

        return $rules;
    }
}
