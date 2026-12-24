<?php

namespace Classivo\Library\Filament\Pages;

use BackedEnum;
use Classivo\Library\Exceptions\LibraryException;
use Classivo\Library\Filament\Concerns\LibraryNavigation;
use Classivo\Library\Models\Book;
use Classivo\Library\Models\BookFine;
use Classivo\Library\Models\BookIssue;
use Classivo\Library\Models\LibraryMember;
use Classivo\Library\Services\LibraryService;
use Classivo\Library\Support\Library;
use Classivo\Library\Support\LibraryPermissions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section as FormSection;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/**
 * Issue / Return Book (spec §16 "Issue / Return Book") — the librarian's daily screen.
 * Pick a member: the page shows their current loans (with due dates, days overdue and
 * the live fine) each with Return / Renew / Mark Lost actions, plus an Issue form to
 * lend an available book. All lending goes through {@see LibraryService} so the rules
 * (availability, borrow limit, fine calc) match the tests and the seeder.
 *
 * @property-read Schema $form
 */
class IssueReturnBook extends Page implements HasForms
{
    use InteractsWithForms, LibraryNavigation;

    protected static string $navKey = 'issue_return';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    public function getTitle(): string
    {
        return __('classivo-library::library.nav.issue_return');
    }

    protected static ?int $navigationSort = 93;

    protected string $view = 'classivo-library::pages.issue-return-book';

    /** @var array<string, mixed> | null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return LibraryPermissions::can(LibraryPermissions::ISSUE)
            || LibraryPermissions::can(LibraryPermissions::RETURN)
            || LibraryPermissions::can(LibraryPermissions::RENEW)
            || LibraryPermissions::can(LibraryPermissions::MARK_LOST);
    }

    public function mount(): void
    {
        $this->form->fill([
            'library_member_id' => request()->integer('member') ?: null,
            'issue_date' => now()->toDateString(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                FormSection::make(__('classivo-library::library.sections.member'))
                    ->columns(2)
                    ->schema([
                        Select::make('library_member_id')->label(__('classivo-library::library.fields.library_member_id'))
                            ->options(fn (): array => $this->memberOptions())
                            ->searchable()
                            ->live()
                            ->columnSpanFull(),
                    ]),
                FormSection::make(__('classivo-library::library.sections.issue_book'))
                    ->visible(fn (Get $get): bool => filled($get('library_member_id')))
                    ->columns(3)
                    ->schema([
                        Select::make('book_id')->label(__('classivo-library::library.fields.book_id'))
                            ->options(fn (): array => $this->bookOptions())
                            ->searchable()
                            ->columnSpan(2),
                        DatePicker::make('issue_date')->label(__('classivo-library::library.fields.issue_date'))->native(false)->default(now()),
                        DatePicker::make('due_date')->label(__('classivo-library::library.fields.due_date'))
                            ->native(false)
                            ->helperText(__('classivo-library::library.help.due_date_days', ['days' => BookFine::current()->issue_duration_days])),
                        Textarea::make('note')->label(__('classivo-library::library.fields.note'))->rows(1)->columnSpanFull(),
                    ]),
            ])
            ->statePath('data');
    }

    /** The selected member, or null. */
    public function member(): ?LibraryMember
    {
        return filled($this->data['library_member_id'] ?? null)
            ? LibraryMember::with(['student', 'staff'])->find($this->data['library_member_id'])
            : null;
    }

    /**
     * The member's currently-outstanding loans, decorated with days overdue + live fine.
     *
     * @return Collection<int, BookIssue>
     */
    public function currentIssues(): Collection
    {
        $member = $this->member();

        if (! $member) {
            return collect();
        }

        $service = app(LibraryService::class);

        return $member->activeIssues()->with('book')->orderBy('due_date')->get()
            ->each(function (BookIssue $issue) use ($service): void {
                $issue->setAttribute('live_days_overdue', $issue->daysOverdue());
                $issue->setAttribute('live_fine', $service->computeFine($issue));
            });
    }

    public function issueBook(): void
    {
        LibraryPermissions::authorize(LibraryPermissions::ISSUE);

        $member = $this->member();
        $book = Book::find($this->data['book_id'] ?? null);

        if (! $member || ! $book) {
            Notification::make()->warning()->title(__('classivo-library::library.messages.pick_both'))->send();

            return;
        }

        try {
            $issue = app(LibraryService::class)->issue($book, $member, [
                'issue_date' => $this->data['issue_date'] ?? null,
                'due_date' => $this->data['due_date'] ?? null,
                'note' => $this->data['note'] ?? null,
            ]);

            $this->data['book_id'] = null;
            $this->data['note'] = null;

            Notification::make()->success()
                ->title(__('classivo-library::library.messages.issued', ['book' => $book->title, 'date' => $issue->due_date->format('d M Y')]))
                ->send();
        } catch (LibraryException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    public function returnBook(int $issueId): void
    {
        LibraryPermissions::authorize(LibraryPermissions::RETURN);

        $issue = BookIssue::find($issueId);

        if (! $issue) {
            return;
        }

        try {
            $returned = app(LibraryService::class)->returnBook($issue);
            $msg = (float) $returned->fine > 0
                ? __('classivo-library::library.messages.returned_fine', ['fine' => Library::currencySymbol().number_format((float) $returned->fine, 2), 'days' => $returned->daysOverdue()])
                : __('classivo-library::library.messages.returned_on_time');

            Notification::make()->success()->title($msg)->send();
        } catch (LibraryException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    public function renewBook(int $issueId): void
    {
        LibraryPermissions::authorize(LibraryPermissions::RENEW);

        $issue = BookIssue::find($issueId);

        if (! $issue) {
            return;
        }

        try {
            $renewed = app(LibraryService::class)->renew($issue);
            Notification::make()->success()->title(__('classivo-library::library.messages.renewed', ['date' => $renewed->due_date->format('d M Y')]))->send();
        } catch (LibraryException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    public function markLost(int $issueId): void
    {
        LibraryPermissions::authorize(LibraryPermissions::MARK_LOST);

        $issue = BookIssue::find($issueId);

        if (! $issue) {
            return;
        }

        try {
            $lost = app(LibraryService::class)->markLost($issue);
            Notification::make()->warning()->title(__('classivo-library::library.messages.marked_lost', ['fine' => Library::currencySymbol().number_format((float) $lost->fine, 2)]))->send();
        } catch (LibraryException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    /** @return array<int, string> */
    protected function memberOptions(): array
    {
        return LibraryMember::query()
            ->with(['student', 'staff'])
            ->orderBy('card_no')
            ->get()
            ->mapWithKeys(fn (LibraryMember $m): array => [$m->id => $m->card_no.' — '.$m->member_name])
            ->all();
    }

    /** @return array<int, string> */
    protected function bookOptions(): array
    {
        return Book::query()
            ->where('available_qty', '>', 0)
            ->orderBy('title')
            ->get()
            ->mapWithKeys(fn (Book $b): array => [$b->id => $b->title.' ('.$b->available_qty.' avail · '.$b->book_no.')'])
            ->all();
    }
}
