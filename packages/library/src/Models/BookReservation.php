<?php

namespace Classivo\Library\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Classivo\Library\Support\Library;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * BookReservation (spec §16 Library — hold / join-queue) — a member's hold on a book.
 * Created by {@see Classivo\Library\Services\LibraryService::reserve} for a library member. Tenant + branch scoped,
 * soft-deleting.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * THE FOUR STATUSES, AND WHICH OF THEM ARE DECISIONS
 * ─────────────────────────────────────────────────────────────────────────────
 *   reserved   ─┐  ACTIVE. A hold awaiting the librarian. The split between the
 *   queued     ─┘  two is a COMPUTED AVAILABILITY FACT, not a decision: you are
 *                  `reserved` when your 1-based `position` falls within the
 *                  book's available copies, and `queued` when it does not. It is
 *                  re-derived every time the queue moves ({@see resequence}).
 *
 *   fulfilled     A DECISION. The librarian has set a copy aside for this member
 *                 until `expires_at`. The member collects it and the copy is
 *                 handed over through the ordinary issue path.
 *   cancelled     A DECISION. The hold is withdrawn, with a reason, and everyone
 *                 behind it moves up.
 *
 * Until the fulfilment work landed, the last two were dead constants: nothing in
 * the codebase ever wrote them, so a hold placed was a hold for ever. They are
 * now written by exactly two methods —
 * {@see Classivo\Library\Services\LibraryService::fulfilReservation()} and
 * {@see Classivo\Library\Services\LibraryService::cancelReservation()} — which any front end can call.
 */
class BookReservation extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    public const STATUS_RESERVED = 'reserved';

    public const STATUS_QUEUED = 'queued';

    public const STATUS_FULFILLED = 'fulfilled';

    public const STATUS_CANCELLED = 'cancelled';

    /** Statuses that still occupy a slot in the queue (not yet issued or cancelled). */
    public const ACTIVE_STATUSES = [self::STATUS_RESERVED, self::STATUS_QUEUED];

    /** Status value => translated label. */
    public static function statusLabels(): array
    {
        return [
            self::STATUS_RESERVED => __('classivo-library::library.enums.reservation.reserved'),
            self::STATUS_QUEUED => __('classivo-library::library.enums.reservation.queued'),
            self::STATUS_FULFILLED => __('classivo-library::library.enums.reservation.fulfilled'),
            self::STATUS_CANCELLED => __('classivo-library::library.enums.reservation.cancelled'),
        ];
    }

    /**
     * How long a fulfilled hold waits on the collection shelf before it lapses.
     * A hold with no expiry is a copy quietly withdrawn from circulation, which
     * is why fulfilment always stamps one.
     */
    public static function holdDays(): int
    {
        return (int) config('classivo-library.hold_days', 7);
    }

    protected $fillable = [
        'school_id',
        'branch_id',
        'book_id',
        'library_member_id',
        'student_id',
        'status',
        'position',
        'reserved_at',
        'fulfilled_at',
        'expires_at',
        'cancelled_at',
        'cancel_reason',
        'decided_by',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'reserved_at' => 'datetime',
            'fulfilled_at' => 'datetime',
            'expires_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(LibraryMember::class, 'library_member_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Library::studentModel());
    }

    /** The librarian who fulfilled or cancelled this hold. */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(Library::userModel(), 'decided_by');
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true);
    }

    /** Holds still waiting on a librarian — the librarian's pending queue. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', self::ACTIVE_STATUSES);
    }

    /** Every active hold on one book, in queue order. */
    public function scopeQueueFor(Builder $query, int $bookId): Builder
    {
        return $query->active()
            ->where('book_id', $bookId)
            ->orderBy('position')
            ->orderBy('id');
    }

    /** A fulfilled hold whose collection window has passed. */
    public function hasLapsed(): bool
    {
        return $this->status === self::STATUS_FULFILLED
            && $this->expires_at !== null
            && $this->expires_at->isPast();
    }
}
