<?php

namespace Classivo\Library\Services;

use Classivo\Library\Exceptions\LibraryException;
use Classivo\Library\Models\Book;
use Classivo\Library\Models\BookFine;
use Classivo\Library\Models\BookIssue;
use Classivo\Library\Models\BookReservation;
use Classivo\Library\Models\LibraryMember;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * LibraryService (spec §16 "Issue / Return Book") — the single home for library
 * lending rules, so the Issue/Return page, the seeder and the tests all share one
 * code path:
 *
 *   • issue()      — validates availability + the member's borrow limit, decrements
 *                    the book's available copies and creates the lending row with a
 *                    due date derived from the branch fine rule.
 *   • returnBook() — stamps the return date, computes the overdue fine (days overdue
 *                    × per-day rate, honouring a grace period and a waiver) and
 *                    restores one available copy.
 *   • renew()      — extends the due date (within the renewal limit).
 *   • markLost()   — closes the lending as lost (availability is NOT restored) and
 *                    charges the book price as the fine.
 *
 * And the hold queue (spec §16 "hold / join-queue"):
 *
 *   • reserve()            — places a hold: `reserved` when a copy is free,
 *                            otherwise `queued` at a 1-based position.
 *   • fulfilReservation()  — sets a copy aside for the member until it expires.
 *                            Does NOT decrement availability; issue() does that
 *                            when the book is actually handed over.
 *   • cancelReservation()  — withdraws a hold, with a reason.
 *   • resequenceQueue()    — re-derives positions and reserved/queued for one
 *                            book. Called whenever a hold leaves the queue; this
 *                            is what makes the queue promote.
 */
class LibraryService
{
    /**
     * Issue a book to a member. Throws {@see LibraryException} when the book has no
     * available copies or the member cannot borrow (unless $force bypasses the
     * member-limit/expiry checks — availability is always enforced).
     *
     * @param  array{issue_date?: mixed, due_date?: mixed, note?: mixed, issued_by?: int|null, force?: bool}  $opts
     */
    public function issue(Book $book, LibraryMember $member, array $opts = []): BookIssue
    {
        $rule = BookFine::current();
        $force = (bool) ($opts['force'] ?? false);

        return DB::transaction(function () use ($book, $member, $opts, $rule, $force): BookIssue {
            // Lock + re-read availability to avoid over-issuing under concurrency.
            $fresh = Book::query()->whereKey($book->getKey())->lockForUpdate()->first() ?? $book;

            if (! $fresh->isAvailable()) {
                throw new LibraryException(__('classivo-library::library.errors.none_to_issue', ['title' => $fresh->title]));
            }

            if (! $force && ! $member->canBorrow()) {
                throw new LibraryException(__('classivo-library::library.errors.cannot_borrow', ['card' => $member->card_no]));
            }

            $issueDate = isset($opts['issue_date']) ? Carbon::parse($opts['issue_date']) : Carbon::today();
            $dueDate = isset($opts['due_date'])
                ? Carbon::parse($opts['due_date'])
                : $issueDate->copy()->addDays((int) $rule->issue_duration_days);

            $issue = BookIssue::create([
                // Stamp tenant/branch explicitly from the book so lending works even
                // when model events are muted (e.g. seeders using WithoutModelEvents).
                'school_id' => $fresh->school_id,
                'branch_id' => $fresh->branch_id,
                'book_id' => $fresh->id,
                'library_member_id' => $member->id,
                'issue_date' => $issueDate->toDateString(),
                'due_date' => $dueDate->toDateString(),
                'fine' => 0,
                'status' => BookIssue::STATUS_ISSUED,
                'note' => $opts['note'] ?? null,
                'issued_by' => $opts['issued_by'] ?? auth()->id(),
            ]);

            $fresh->decrement('available_qty');

            return $issue;
        });
    }

    /**
     * Place a member's hold on a book (spec §16 hold / join-queue). Returns a
     * {@see BookReservation}: `reserved` when a physical copy is free to hold,
     * otherwise `queued` with the member's 1-based waiting `position`. Idempotent —
     * an existing active hold by the same member on the same book is returned as-is
     * rather than duplicated.
     *
     * @param  array{note?: string|null}  $opts
     */
    public function reserve(Book $book, LibraryMember $member, array $opts = []): BookReservation
    {
        return DB::transaction(function () use ($book, $member, $opts): BookReservation {
            $existing = BookReservation::query()
                ->where('book_id', $book->id)
                ->where('library_member_id', $member->id)
                ->whereIn('status', BookReservation::ACTIVE_STATUSES)
                ->first();

            if ($existing) {
                return $existing;
            }

            // Holds already placed ahead of this member decide both the queue position
            // and whether a physical copy remains free to reserve right now.
            $activeAhead = BookReservation::query()
                ->where('book_id', $book->id)
                ->whereIn('status', BookReservation::ACTIVE_STATUSES)
                ->count();

            $available = (int) $book->available_qty > $activeAhead;

            return BookReservation::create([
                'school_id' => $book->school_id,
                'branch_id' => $book->branch_id,
                'book_id' => $book->id,
                'library_member_id' => $member->id,
                'student_id' => $member->student_id,
                'status' => $available ? BookReservation::STATUS_RESERVED : BookReservation::STATUS_QUEUED,
                'position' => $activeAhead + 1,
                'reserved_at' => now(),
                'note' => $opts['note'] ?? null,
            ]);
        });
    }

    /**
     * FULFIL a hold: set a copy aside for this member until it expires.
     *
     * ─────────────────────────────────────────────────────────────────────────
     * WHAT FULFILMENT IS, AND WHAT IT DELIBERATELY IS NOT
     * ─────────────────────────────────────────────────────────────────────────
     * It is the librarian saying "a copy is waiting on the hold shelf with your
     * name on it until {@see BookReservation::holdDays()} days from now". It is
     * NOT the loan. `available_qty` is deliberately NOT decremented here, and
     * that is the single most important line in this method: {@see issue()}
     * decrements it when the book is actually handed over, and decrementing in
     * both places would take two copies out of circulation for one lending.
     *
     * The one hard precondition is that a copy exists to hold at all — you
     * cannot set aside a book that is not on the shelf — so this throws
     * {@see LibraryException} when `available_qty` is zero, exactly as issue()
     * does. The book row is locked while that is checked, for the same reason.
     *
     * Fulfilling removes the hold from the active queue, so everyone behind it
     * moves up ({@see resequenceQueue()}).
     *
     * @param  array{expires_at?: mixed, decided_by?: int|null}  $opts
     */
    public function fulfilReservation(BookReservation $reservation, array $opts = []): BookReservation
    {
        if (! $reservation->isActive()) {
            throw new LibraryException(__('classivo-library::library.errors.hold_closed'));
        }

        return DB::transaction(function () use ($reservation, $opts): BookReservation {
            // Lock + re-read availability, exactly as issue() does: two holds
            // fulfilled at the same instant must not both claim the last copy.
            $book = Book::query()->whereKey($reservation->book_id)->lockForUpdate()->first();

            if ($book === null) {
                throw new LibraryException(__('classivo-library::library.errors.book_missing'));
            }

            if (! $book->isAvailable()) {
                throw new LibraryException(__('classivo-library::library.errors.none_to_hold', ['title' => $book->title]));
            }

            $expiresAt = isset($opts['expires_at'])
                ? Carbon::parse($opts['expires_at'])
                : Carbon::now()->addDays(BookReservation::holdDays());

            $reservation->forceFill([
                'status' => BookReservation::STATUS_FULFILLED,
                'fulfilled_at' => now(),
                'expires_at' => $expiresAt,
                'decided_by' => $opts['decided_by'] ?? auth()->id(),
            ])->save();

            $this->resequenceQueue((int) $reservation->book_id);

            return $reservation->refresh();
        });
    }

    /**
     * CANCEL a hold, and promote the queue behind it.
     *
     * Cancelling is the half that makes the queue a queue rather than a list
     * that only grows: the hold leaves the active set and every remaining hold
     * on that book is renumbered and re-classified ({@see resequenceQueue()}),
     * so the member who was third becomes second, and whoever now falls within
     * the available copies flips from `queued` to `reserved`.
     *
     * @param  array{decided_by?: int|null}  $opts
     */
    public function cancelReservation(BookReservation $reservation, ?string $reason = null, array $opts = []): BookReservation
    {
        if (! $reservation->isActive()) {
            throw new LibraryException(__('classivo-library::library.errors.hold_closed'));
        }

        return DB::transaction(function () use ($reservation, $reason, $opts): BookReservation {
            $reservation->forceFill([
                'status' => BookReservation::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
                'decided_by' => $opts['decided_by'] ?? auth()->id(),
            ])->save();

            $this->resequenceQueue((int) $reservation->book_id);

            return $reservation->refresh();
        });
    }

    /**
     * Re-derive the whole active queue for one book: 1-based positions with no
     * gaps, and `reserved` vs `queued` recomputed from the copies actually on
     * the shelf.
     *
     * This is the rule {@see reserve()} applies when a hold is PLACED, applied
     * again every time one LEAVES — which is what was missing. Without it a
     * `position` was frozen at creation for ever, so cancelling the person in
     * front of you left you at position 2 of a one-copy book indefinitely.
     *
     * Only touches rows whose position or status actually changes, so it does
     * not churn `updated_at` (or the activity log) across the whole queue.
     */
    public function resequenceQueue(int $bookId): void
    {
        $available = (int) (Book::query()->whereKey($bookId)->value('available_qty') ?? 0);

        BookReservation::query()
            ->queueFor($bookId)
            ->get()
            ->values()
            ->each(function (BookReservation $hold, int $index) use ($available): void {
                $position = $index + 1;
                $status = $position <= $available
                    ? BookReservation::STATUS_RESERVED
                    : BookReservation::STATUS_QUEUED;

                if ((int) $hold->position === $position && $hold->status === $status) {
                    return;
                }

                $hold->forceFill(['position' => $position, 'status' => $status])->save();
            });
    }

    /**
     * Return an issued book: stamp the return date, compute the overdue fine and
     * restore one available copy.
     *
     * @param  array{return_date?: mixed, condition?: string|null, fine?: float|null, fine_waived?: bool, fine_waived_reason?: string|null, note?: mixed, returned_by?: int|null}  $opts
     */
    public function returnBook(BookIssue $issue, array $opts = []): BookIssue
    {
        if (! $issue->isOutstanding()) {
            throw new LibraryException(__('classivo-library::library.errors.lending_closed'));
        }

        $returnDate = isset($opts['return_date']) ? Carbon::parse($opts['return_date']) : Carbon::today();
        $waived = (bool) ($opts['fine_waived'] ?? false);

        // Fine = billable overdue days × per-day rate, unless explicitly overridden or waived.
        $computed = $this->computeFine($issue, $returnDate);
        $fine = $waived ? 0.0 : (array_key_exists('fine', $opts) && $opts['fine'] !== null ? (float) $opts['fine'] : $computed);

        return DB::transaction(function () use ($issue, $opts, $returnDate, $fine, $waived): BookIssue {
            $issue->update([
                'return_date' => $returnDate->toDateString(),
                'fine' => round($fine, 2),
                'fine_waived' => $waived,
                'fine_waived_reason' => $waived ? ($opts['fine_waived_reason'] ?? null) : null,
                'condition' => $opts['condition'] ?? 'good',
                'status' => BookIssue::STATUS_RETURNED,
                'note' => $opts['note'] ?? $issue->note,
                'returned_by' => $opts['returned_by'] ?? auth()->id(),
            ]);

            $issue->book?->increment('available_qty');

            return $issue->refresh();
        });
    }

    /**
     * Renew a lending: push the due date out by the configured duration (or to a
     * supplied date). Throws once the renewal limit is exceeded.
     *
     * @param  array{due_date?: mixed}  $opts
     */
    public function renew(BookIssue $issue, array $opts = []): BookIssue
    {
        if (! $issue->isOutstanding()) {
            throw new LibraryException(__('classivo-library::library.errors.not_outstanding'));
        }

        $rule = BookFine::current();

        if ((int) $issue->renew_count >= (int) $rule->renewal_limit) {
            throw new LibraryException(__('classivo-library::library.errors.renewal_limit', ['limit' => $rule->renewal_limit]));
        }

        $newDue = isset($opts['due_date'])
            ? Carbon::parse($opts['due_date'])
            : Carbon::parse($issue->due_date)->addDays((int) $rule->issue_duration_days);

        $issue->update([
            'due_date' => $newDue->toDateString(),
            'renew_count' => (int) $issue->renew_count + 1,
        ]);

        return $issue->refresh();
    }

    /**
     * Close a lending as lost: charge the book price as the fine and do NOT restore
     * availability (the copy is gone).
     *
     * @param  array{return_date?: mixed, fine?: float|null, note?: mixed, returned_by?: int|null}  $opts
     */
    public function markLost(BookIssue $issue, array $opts = []): BookIssue
    {
        if (! $issue->isOutstanding()) {
            throw new LibraryException(__('classivo-library::library.errors.lending_closed'));
        }

        $fine = array_key_exists('fine', $opts) && $opts['fine'] !== null
            ? (float) $opts['fine']
            : (float) ($issue->book?->price ?? 0);

        $issue->update([
            'return_date' => isset($opts['return_date']) ? Carbon::parse($opts['return_date'])->toDateString() : Carbon::today()->toDateString(),
            'fine' => round($fine, 2),
            'condition' => 'lost',
            'status' => BookIssue::STATUS_LOST,
            'note' => $opts['note'] ?? $issue->note,
            'returned_by' => $opts['returned_by'] ?? auth()->id(),
        ]);

        return $issue->refresh();
    }

    /**
     * The overdue fine for a lending as of a return date: billable days (overdue days
     * beyond the grace period) × the per-day rate from the branch fine rule.
     */
    public function computeFine(BookIssue $issue, mixed $returnDate = null): float
    {
        $rule = BookFine::current();
        $overdue = $issue->daysOverdue($returnDate);
        $billable = max(0, $overdue - (int) $rule->grace_days);

        return round($billable * (float) $rule->fine_per_day, 2);
    }
}
