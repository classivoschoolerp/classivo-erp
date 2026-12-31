<?php

namespace Classivo\Communication\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Classivo\Core\Models\AcademicSession;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A work-allocation task (exam duty, event duty, admin, maintenance) assigned to
 * one or more staff members, each with their own progress.
 *
 * session_id is recorded but not globally scoped: duties are not academic-year
 * records and must not disappear when the session rolls over.
 */
class Task extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    protected $table = 'tasks';

    public const CATEGORIES = ['exam_duty', 'event_duty', 'admin', 'maintenance', 'general'];

    public const PRIORITIES = ['low', 'medium', 'high', 'urgent'];

    public const PRIORITY_COLORS = ['low' => 'gray', 'medium' => 'info', 'high' => 'warning', 'urgent' => 'danger'];

    public const STATUSES = ['open', 'in_progress', 'submitted', 'completed', 'cancelled'];

    public const STATUS_COLORS = [
        'open' => 'gray', 'in_progress' => 'warning', 'submitted' => 'info', 'completed' => 'success', 'cancelled' => 'danger',
    ];

    protected $fillable = [
        'school_id', 'branch_id', 'session_id', 'title', 'description', 'category', 'priority', 'status',
        'due_at', 'created_by', 'related_type', 'related_id',
    ];

    /** Database defaults mirrored on the model, so a freshly created instance already carries them. */
    protected $attributes = ['category' => 'general', 'priority' => 'medium', 'status' => 'open'];

    protected function casts(): array
    {
        return ['due_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (Task $task): void {
            if (blank($task->created_by) && auth()->check()) {
                $task->created_by = auth()->id();
            }

            if (blank($task->session_id) && current_session_id() !== null) {
                $task->session_id = current_session_id();
            }
        });
    }

    /** @return array<string, string> */
    public static function categoryOptions(): array
    {
        return static::translated(self::CATEGORIES, 'task_categories');
    }

    /** @return array<string, string> */
    public static function priorityOptions(): array
    {
        return static::translated(self::PRIORITIES, 'task_priorities');
    }

    /** @return array<string, string> */
    public static function statusOptions(): array
    {
        return static::translated(self::STATUSES, 'task_status');
    }

    /** @return array<string, string> */
    private static function translated(array $keys, string $group): array
    {
        $out = [];
        foreach ($keys as $k) {
            $out[$k] = __('classivo-communication::communication.'.$group.'.'.$k);
        }

        return $out;
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TaskAssignment::class);
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(TaskChecklistItem::class)->orderBy('sort');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(config('classivo.user_model'), 'created_by');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'session_id');
    }

    public function isOverdue(): bool
    {
        return $this->due_at !== null
            && $this->due_at->isPast()
            && ! in_array($this->status, ['completed', 'cancelled'], true);
    }

    /**
     * Human label of the record this task points at. `event` is built in; other
     * types (e.g. exam_schedule) come from config `classivo-communication.task_related`.
     */
    public function relatedLabel(): ?string
    {
        if (! $this->related_type || ! $this->related_id) {
            return null;
        }

        if ($this->related_type === 'event') {
            return Event::query()->find($this->related_id)?->title ?? 'Event #'.$this->related_id;
        }

        $class = config('classivo-communication.task_related.'.$this->related_type);

        if (! is_string($class) || ! class_exists($class)) {
            return null;
        }

        $record = $class::query()->find($this->related_id);

        return $record === null
            ? $this->related_type.' #'.$this->related_id
            : (string) ($record->title ?? $record->name ?? $this->related_type.' #'.$this->related_id);
    }

    public function markInProgress(): self
    {
        if ($this->status === 'open') {
            $this->status = 'in_progress';
            $this->save();
        }

        return $this;
    }

    public function cancel(): self
    {
        $this->status = 'cancelled';
        $this->save();

        return $this;
    }

    /** Roll the task status up from its assignments (all completed = completed, and so on). */
    public function syncStatusFromAssignments(): self
    {
        if ($this->status === 'cancelled') {
            return $this;
        }

        $statuses = $this->assignments()->pluck('status');

        if ($statuses->isEmpty()) {
            return $this;
        }

        $new = match (true) {
            $statuses->every(fn (string $s): bool => $s === 'completed') => 'completed',
            $statuses->every(fn (string $s): bool => in_array($s, ['submitted', 'completed'], true)) => 'submitted',
            $statuses->contains(fn (string $s): bool => in_array($s, ['in_progress', 'submitted', 'completed'], true)) => 'in_progress',
            default => 'open',
        };

        if ($new !== $this->status) {
            $this->status = $new;
            $this->save();
        }

        return $this;
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->whereNotNull('due_at')->where('due_at', '<', now())->whereNotIn('status', ['completed', 'cancelled']);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNotIn('status', ['completed', 'cancelled']);
    }
}
