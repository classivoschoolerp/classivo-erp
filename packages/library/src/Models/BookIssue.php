<?php

namespace Classivo\Library\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Classivo\Library\Support\Library;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * BookIssue (spec §16 "Issue / Return Book") — a single lending: a book issued to a
 * library member with an issue and due date. The lifecycle (decrementing the book's
 * available copies on issue, computing the overdue fine and restoring availability on
 * return) is owned by {@see Classivo\Library\Services\LibraryService}; this model carries the row
 * plus the overdue/fine helpers. Tenant + branch scoped, soft-deleting.
 */
class BookIssue extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    public const STATUS_ISSUED = 'issued';

    public const STATUS_RETURNED = 'returned';

    public const STATUS_LOST = 'lost';

    /** Status value => translated label. */
    public static function statusLabels(): array
    {
        return [
            self::STATUS_ISSUED => __('classivo-library::library.enums.issue.issued'),
            self::STATUS_RETURNED => __('classivo-library::library.enums.issue.returned'),
            self::STATUS_LOST => __('classivo-library::library.enums.issue.lost'),
        ];
    }

    public const STATUS_COLORS = [
        self::STATUS_ISSUED => 'warning',
        self::STATUS_RETURNED => 'success',
        self::STATUS_LOST => 'danger',
    ];

    protected $fillable = [
        'school_id',
        'branch_id',
        'book_id',
        'library_member_id',
        'issue_date',
        'due_date',
        'return_date',
        'fine',
        'fine_waived',
        'fine_waived_reason',
        'condition',
        'status',
        'renew_count',
        'note',
        'issued_by',
        'returned_by',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'return_date' => 'date',
            'fine' => 'decimal:2',
            'fine_waived' => 'boolean',
            'renew_count' => 'integer',
        ];
    }

    // ---------------------------------------------------------------------
    // Relationships
    // ---------------------------------------------------------------------

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(LibraryMember::class, 'library_member_id');
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(Library::userModel(), 'issued_by');
    }

    public function returnedBy(): BelongsTo
    {
        return $this->belongsTo(Library::userModel(), 'returned_by');
    }

    // ---------------------------------------------------------------------
    // Derived attributes / helpers
    // ---------------------------------------------------------------------

    public function isOutstanding(): bool
    {
        return $this->status === self::STATUS_ISSUED;
    }

    /**
     * Whole days a lending is overdue as of a reference date (default: its return
     * date, else today). Zero when returned on time or not yet due.
     */
    public function daysOverdue(mixed $asOf = null): int
    {
        if ($this->due_date === null) {
            return 0;
        }

        $reference = $asOf !== null
            ? Carbon::parse($asOf)
            : ($this->return_date ?? Carbon::today());

        if ($reference->lessThanOrEqualTo($this->due_date)) {
            return 0;
        }

        return (int) $this->due_date->diffInDays($reference);
    }

    /** True when still on loan and past its due date. */
    public function getIsOverdueAttribute(): bool
    {
        return $this->isOutstanding() && $this->daysOverdue() > 0;
    }
}
