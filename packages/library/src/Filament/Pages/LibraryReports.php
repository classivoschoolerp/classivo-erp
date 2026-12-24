<?php

namespace Classivo\Library\Filament\Pages;

use BackedEnum;
use Classivo\Library\Filament\Concerns\LibraryNavigation;
use Classivo\Library\Models\Book;
use Classivo\Library\Models\BookCategory;
use Classivo\Library\Models\BookIssue;
use Classivo\Library\Models\LibraryMember;
use Classivo\Library\Support\Library;
use Classivo\Library\Support\LibraryPermissions;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/**
 * Library Reports (spec §16 "Library reports" / §31.6) — one page with the core
 * library reports: currently issued, overdue/due-return, member-wise history,
 * most-issued books and category-wise stock, plus the total fine collected. Each
 * report is a public method so the tests and the Blade view share one query path.
 */
class LibraryReports extends Page
{
    use LibraryNavigation;

    protected static string $navKey = 'reports';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    public function getTitle(): string
    {
        return __('classivo-library::library.nav.reports');
    }

    protected static ?int $navigationSort = 97;

    protected string $view = 'classivo-library::pages.library-reports';

    public static function canAccess(): bool
    {
        return LibraryPermissions::can(LibraryPermissions::REPORTS_VIEW);
    }

    /**
     * Books currently on loan (status issued).
     *
     * @return Collection<int, BookIssue>
     */
    public function issuedIssues(): Collection
    {
        return BookIssue::query()
            ->where('status', BookIssue::STATUS_ISSUED)
            ->with(['book', 'member.student', 'member.staff'])
            ->orderBy('due_date')
            ->get();
    }

    /**
     * Overdue loans: still out and past their due date.
     *
     * @return Collection<int, BookIssue>
     */
    public function overdueIssues(): Collection
    {
        return BookIssue::query()
            ->where('status', BookIssue::STATUS_ISSUED)
            ->whereDate('due_date', '<', now()->toDateString())
            ->with(['book', 'member.student', 'member.staff'])
            ->orderBy('due_date')
            ->get()
            ->each(fn (BookIssue $i) => $i->setAttribute('live_days_overdue', $i->daysOverdue()));
    }

    /**
     * Member-wise history: per member, lifetime issues, how many are still out, how many
     * came back and the fines charged. Busiest borrower first.
     *
     * @return Collection<int, object>
     */
    public function memberWise(): Collection
    {
        return LibraryMember::query()
            ->with(['student', 'staff'])
            ->withCount([
                'bookIssues as total_issued',
                'bookIssues as currently_out' => fn ($q) => $q->where('status', BookIssue::STATUS_ISSUED),
                'bookIssues as returned_count' => fn ($q) => $q->where('status', BookIssue::STATUS_RETURNED),
            ])
            ->withSum('bookIssues as total_fine', 'fine')
            ->get()
            ->map(fn (LibraryMember $m): object => (object) [
                'card_no' => $m->card_no,
                'member' => $m->member_name,
                'type' => $m->member_type_label,
                'total_issued' => (int) $m->total_issued,
                'currently_out' => (int) $m->currently_out,
                'returned' => (int) $m->returned_count,
                'total_fine' => (float) $m->total_fine,
            ])
            ->sortByDesc('total_issued')
            ->values();
    }

    /**
     * Most-issued books (by lifetime issue count).
     *
     * @return Collection<int, object>
     */
    public function mostIssued(int $limit = 10): Collection
    {
        return Book::query()
            ->withCount('issues')
            ->orderByDesc('issues_count')
            ->orderBy('title')
            ->limit($limit)
            ->get()
            ->map(fn (Book $b): object => (object) [
                'title' => $b->title,
                'book_no' => $b->book_no,
                'issues_count' => (int) $b->issues_count,
            ]);
    }

    /**
     * Category-wise stock: total copies vs currently available.
     *
     * @return Collection<int, object>
     */
    public function categoryStock(): Collection
    {
        return BookCategory::query()
            ->withCount('books')
            ->withSum('books as total_qty', 'quantity')
            ->withSum('books as available_qty_sum', 'available_qty')
            ->orderBy('name')
            ->get()
            ->map(fn (BookCategory $c): object => (object) [
                'category' => $c->name,
                'titles' => (int) $c->books_count,
                'total_qty' => (int) $c->total_qty,
                'available' => (int) $c->available_qty_sum,
                'on_loan' => (int) $c->total_qty - (int) $c->available_qty_sum,
            ]);
    }

    /** Total fine charged across all returned/lost lendings. */
    public function totalFineCollected(): float
    {
        return (float) BookIssue::query()->sum('fine');
    }
}
