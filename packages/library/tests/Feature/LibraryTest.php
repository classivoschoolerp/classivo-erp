<?php

namespace Classivo\Library\Tests\Feature;

use Classivo\Library\Exceptions\LibraryException;
use Classivo\Library\Filament\Pages\LibraryReports;
use Classivo\Library\Models\BookCategory;
use Classivo\Library\Models\BookFine;
use Classivo\Library\Models\BookIssue;
use Classivo\Library\Models\BookReservation;
use Classivo\Library\Services\LibraryService;
use Classivo\Library\Tests\TestCase;

class LibraryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->foundation();

        BookFine::create([
            'name' => 'Default fine rule',
            'fine_per_day' => 2,
            'issue_duration_days' => 14,
            'grace_days' => 0,
            'max_books' => 3,
            'renewal_limit' => 2,
            'status' => true,
        ]);
    }

    public function test_issuing_a_book_decrements_availability_and_creates_an_issue_row(): void
    {
        $book = $this->makeBook(['quantity' => 3, 'available_qty' => 3]);
        $member = $this->makeMember();

        $issue = app(LibraryService::class)->issue($book, $member, ['issue_date' => '2030-01-01']);

        $this->assertSame(2, $book->fresh()->available_qty);
        $this->assertSame(1, $member->bookIssues()->count());
        $this->assertSame(BookIssue::STATUS_ISSUED, $issue->status);
        $this->assertSame('2030-01-15', $issue->due_date->toDateString());
    }

    public function test_returning_after_the_due_date_computes_fine_and_restores_availability(): void
    {
        $book = $this->makeBook(['quantity' => 1, 'available_qty' => 1]);
        $member = $this->makeMember();

        $issue = app(LibraryService::class)->issue($book, $member, [
            'issue_date' => '2030-03-01',
            'due_date' => '2030-03-10',
        ]);
        $this->assertSame(0, $book->fresh()->available_qty);

        $returned = app(LibraryService::class)->returnBook($issue, ['return_date' => '2030-03-15']);

        $this->assertSame(BookIssue::STATUS_RETURNED, $returned->status);
        $this->assertSame(5, $returned->daysOverdue());
        $this->assertSame('10.00', $returned->fine);
        $this->assertSame(1, $book->fresh()->available_qty);
    }

    public function test_grace_days_and_waiver_reduce_the_fine(): void
    {
        BookFine::query()->update(['grace_days' => 3]);
        $service = app(LibraryService::class);
        $member = $this->makeMember(['max_books' => 10]);

        $issue = $service->issue($this->makeBook(['available_qty' => 1]), $member, ['issue_date' => '2030-03-01', 'due_date' => '2030-03-10']);
        $this->assertSame(4.0, $service->computeFine($issue, '2030-03-15'));

        $waived = $service->returnBook($issue, ['return_date' => '2030-03-15', 'fine_waived' => true, 'fine_waived_reason' => 'Goodwill']);
        $this->assertSame('0.00', $waived->fine);
        $this->assertTrue($waived->fine_waived);
    }

    public function test_returning_on_time_incurs_no_fine(): void
    {
        $book = $this->makeBook(['available_qty' => 1]);
        $issue = app(LibraryService::class)->issue($book, $this->makeMember(), [
            'issue_date' => '2030-04-01',
            'due_date' => '2030-04-15',
        ]);

        $returned = app(LibraryService::class)->returnBook($issue, ['return_date' => '2030-04-10']);

        $this->assertSame('0.00', $returned->fine);
        $this->assertSame(0, $returned->daysOverdue());
    }

    public function test_cannot_issue_a_book_with_zero_available_copies(): void
    {
        $book = $this->makeBook(['quantity' => 1, 'available_qty' => 0]);

        $this->expectException(LibraryException::class);

        app(LibraryService::class)->issue($book, $this->makeMember());
    }

    public function test_member_limit_blocks_issue_unless_forced(): void
    {
        $service = app(LibraryService::class);
        $member = $this->makeMember(['max_books' => 1]);

        $service->issue($this->makeBook(['available_qty' => 1]), $member);

        try {
            $service->issue($this->makeBook(['available_qty' => 1]), $member);
            $this->fail('Expected the borrow limit to be enforced.');
        } catch (LibraryException) {
            $this->assertSame(1, $member->activeIssues()->count());
        }

        $service->issue($this->makeBook(['available_qty' => 1]), $member, ['force' => true]);
        $this->assertSame(2, $member->activeIssues()->count());
    }

    public function test_renewal_extends_due_date_until_the_limit(): void
    {
        $service = app(LibraryService::class);
        $issue = $service->issue($this->makeBook(['available_qty' => 1]), $this->makeMember(), [
            'issue_date' => '2030-05-01',
        ]);

        $issue = $service->renew($issue);
        $this->assertSame('2030-05-29', $issue->due_date->toDateString());
        $this->assertSame(1, $issue->renew_count);

        $service->renew($issue);

        $this->expectException(LibraryException::class);
        $service->renew($issue->refresh());
    }

    public function test_marking_lost_charges_the_price_and_keeps_the_copy_out(): void
    {
        $book = $this->makeBook(['quantity' => 1, 'available_qty' => 1, 'price' => 350]);
        $service = app(LibraryService::class);
        $issue = $service->issue($book, $this->makeMember());

        $lost = $service->markLost($issue);

        $this->assertSame(BookIssue::STATUS_LOST, $lost->status);
        $this->assertSame('350.00', $lost->fine);
        $this->assertSame(0, $book->fresh()->available_qty);
    }

    public function test_reservation_queue_promotes_when_a_hold_is_cancelled(): void
    {
        $service = app(LibraryService::class);
        $book = $this->makeBook(['quantity' => 1, 'available_qty' => 1]);

        $first = $service->reserve($book, $this->makeMember());
        $second = $service->reserve($book, $this->makeMember());
        $third = $service->reserve($book, $this->makeMember());

        $this->assertSame(BookReservation::STATUS_RESERVED, $first->status);
        $this->assertSame(BookReservation::STATUS_QUEUED, $second->status);
        $this->assertSame(3, $third->position);

        $service->cancelReservation($first, 'No longer needed');

        $this->assertSame(1, $second->fresh()->position);
        $this->assertSame(BookReservation::STATUS_RESERVED, $second->fresh()->status);
        $this->assertSame(2, $third->fresh()->position);
    }

    public function test_reserving_twice_is_idempotent_and_fulfilment_does_not_touch_stock(): void
    {
        $service = app(LibraryService::class);
        $book = $this->makeBook(['quantity' => 2, 'available_qty' => 2]);
        $member = $this->makeMember();

        $hold = $service->reserve($book, $member);
        $this->assertTrue($hold->is($service->reserve($book, $member)));

        $fulfilled = $service->fulfilReservation($hold);

        $this->assertSame(BookReservation::STATUS_FULFILLED, $fulfilled->status);
        $this->assertNotNull($fulfilled->expires_at);
        $this->assertSame(2, $book->fresh()->available_qty);
    }

    public function test_reports_return_correct_rows(): void
    {
        $member = $this->makeMember(['max_books' => 10]);
        $service = app(LibraryService::class);

        $overdue = $service->issue($this->makeBook(['available_qty' => 1]), $member, ['due_date' => now()->subDays(4)->toDateString()]);
        $service->issue($this->makeBook(['available_qty' => 1]), $member, ['due_date' => now()->addDays(7)->toDateString()]);

        $report = new LibraryReports;

        $rows = $report->overdueIssues();
        $this->assertCount(1, $rows);
        $this->assertSame($overdue->id, $rows->first()->id);
        $this->assertSame(4, $rows->first()->live_days_overdue);

        $row = $report->memberWise()->firstWhere('card_no', $member->card_no);
        $this->assertSame(2, $row->total_issued);
        $this->assertSame(2, $row->currently_out);
        $this->assertSame(0, $row->returned);
    }

    public function test_staff_members_resolve_through_the_hr_package_model(): void
    {
        $member = $this->makeStaffMember();

        $this->assertSame('Teacher '.$member->staff->last_name, $member->member_name);
        $this->assertSame('Staff', $member->member_type_label);
        $this->assertTrue($member->canBorrow());
    }

    public function test_records_are_tenant_and_branch_stamped_and_hooks_apply(): void
    {
        $category = BookCategory::create(['name' => 'Auto Cat', 'status' => true]);
        $book = $this->makeBook(['quantity' => 4, 'book_no' => 'HOOK-1']);
        $member = $this->makeMember();
        $issue = app(LibraryService::class)->issue($book, $member);

        foreach ([$category, $book, $member, $issue] as $model) {
            $this->assertSame(current_school_id(), $model->school_id);
            $this->assertSame(current_branch_id(), $model->branch_id);
        }

        $this->assertSame(3, $book->fresh()->available_qty);
        $this->assertSame('HOOK-1', $book->barcode);
        $this->assertSame('LIB0001', $member->card_no);
    }
}
