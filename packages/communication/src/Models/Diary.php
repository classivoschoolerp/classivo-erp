<?php

namespace Classivo\Communication\Models;

use Classivo\Communication\Events\DiaryPublished;
use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Classivo\Core\Models\AcademicSession;
use Classivo\Core\Models\ClassSection;
use Classivo\Core\Models\Subject;
use Classivo\Students\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

/**
 * Diary: the daily communication log a school sends home (classwork notes,
 * homework notes, remarks about one child, circulars) with parent acknowledgement.
 *
 * NOT {@see Homework}. Homework is the graded-assignment module (marks, a due
 * date, a submission per student). A diary entry is a message; the only thing
 * that comes back is a {@see DiaryAcknowledgement}.
 *
 * Audience ladder, widest first: no class section and no student = whole school
 * (circular); class_section_id = that section; + subject_id = that subject's
 * slot; student_id = one child, privately.
 *
 * Draft vs published: `published_at` NULL means the entry exists only for its
 * author. Nothing reaches a parent until publish() stamps it.
 *
 * session_id is recorded but not globally scoped: a school circular is not an
 * academic-year-bound record and must not vanish when the session rolls over.
 */
class Diary extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    protected $table = 'diaries';

    public const TYPES = ['classwork', 'homework_note', 'remark', 'circular'];

    public const TYPE_COLORS = [
        'classwork' => 'info',
        'homework_note' => 'warning',
        'remark' => 'danger',
        'circular' => 'success',
    ];

    protected $fillable = [
        'school_id', 'branch_id', 'session_id', 'class_section_id', 'subject_id', 'student_id', 'type',
        'title', 'content', 'date', 'created_by', 'published_at', 'requires_acknowledgement',
    ];

    /** Database defaults mirrored on the model, so a freshly created instance already carries them. */
    protected $attributes = ['type' => 'classwork', 'requires_acknowledgement' => false];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'published_at' => 'datetime',
            'requires_acknowledgement' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Diary $diary): void {
            if (blank($diary->created_by) && auth()->check()) {
                $diary->created_by = auth()->id();
            }

            if (blank($diary->session_id) && current_session_id() !== null) {
                $diary->session_id = current_session_id();
            }

            if (blank($diary->date)) {
                $diary->date = now()->toDateString();
            }
        });
    }

    /** @return array<string, string> */
    public static function typeOptions(): array
    {
        $out = [];
        foreach (self::TYPES as $t) {
            $out[$t] = __('classivo-communication::communication.diary_types.'.$t);
        }

        return $out;
    }

    public function classSection(): BelongsTo
    {
        return $this->belongsTo(ClassSection::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(config('classivo.user_model'), 'created_by');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'session_id');
    }

    public function acknowledgements(): HasMany
    {
        return $this->hasMany(DiaryAcknowledgement::class);
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }

    /** Send it home. Idempotent: re-publishing keeps the original timestamp. */
    public function publish(): self
    {
        if (! $this->isPublished()) {
            $this->published_at = now();
            $this->save();
            DiaryPublished::dispatch($this);
        }

        return $this;
    }

    public function unpublish(): self
    {
        $this->published_at = null;
        $this->save();

        return $this;
    }

    /**
     * The students this entry is addressed to (the denominator of the
     * acknowledgement tracker). A private note names its student directly and is
     * returned whatever that student's status is; section / school-wide entries
     * filter to active students.
     */
    public function audienceStudentQuery(): Builder
    {
        if ($this->student_id !== null) {
            return Student::query()->where('id', $this->student_id);
        }

        $query = Student::query()->where('status', 'active');

        if ($this->class_section_id !== null) {
            $query->where('class_section_id', $this->class_section_id);
        }

        return $query;
    }

    /** @return Collection<int, Student> */
    public function audienceStudents(): Collection
    {
        return $this->audienceStudentQuery()->get();
    }

    /**
     * Constrain a query to the entries these students may read: published only,
     * then the audience ladder. $classSectionIds is passed in so one query
     * serves a parent with children in several sections.
     *
     * @param  array<int, int>  $studentIds
     * @param  array<int, int>  $classSectionIds
     */
    public function scopeVisibleToStudent(Builder $query, array $studentIds, array $classSectionIds): Builder
    {
        return $query
            ->whereNotNull('published_at')
            ->where(function (Builder $q) use ($studentIds, $classSectionIds): void {
                $q->whereIn('student_id', $studentIds ?: [0])
                    ->orWhere(fn (Builder $inner) => $inner->whereNull('student_id')->whereIn('class_section_id', $classSectionIds ?: [0]))
                    ->orWhere(fn (Builder $inner) => $inner->whereNull('student_id')->whereNull('class_section_id'));
            });
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at');
    }

    public function scopeDraft(Builder $query): Builder
    {
        return $query->whereNull('published_at');
    }
}
