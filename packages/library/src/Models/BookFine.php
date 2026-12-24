<?php

namespace Classivo\Library\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * BookFine (spec §16 "Settings: … Fine per day, Issue duration days, Max books,
 * Renewal limit") — the library lending RULES for a branch: the per-day overdue fine
 * rate plus the issue duration, per-member book limit and renewal limit that
 * {@see Classivo\Library\Services\LibraryService} consults. Resolve the active rule for the current
 * branch with {@see BookFine::current()} — it always returns a usable instance,
 * falling back to sane in-memory defaults when none is configured yet. Tenant + branch
 * scoped, soft-deleting.
 */
class BookFine extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'school_id',
        'branch_id',
        'name',
        'fine_per_day',
        'issue_duration_days',
        'grace_days',
        'max_books',
        'renewal_limit',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'fine_per_day' => 'decimal:2',
            'issue_duration_days' => 'integer',
            'grace_days' => 'integer',
            'max_books' => 'integer',
            'renewal_limit' => 'integer',
            'status' => 'boolean',
        ];
    }

    /** Sensible defaults used when a branch has not configured a rule yet. */
    /**
     * The active fine rule for the current branch, or an unsaved instance pre-filled
     * with {@see config('classivo-library.defaults')} so callers can always read a rate/duration.
     */
    public static function current(): self
    {
        return static::query()->where('status', true)->latest('id')->first()
            ?? new self((array) config('classivo-library.defaults'));
    }
}
