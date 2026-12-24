<?php

namespace Classivo\Library\Tests\Feature;

use Classivo\Library\Database\Seeders\LibraryPermissionSeeder;
use Classivo\Library\Filament\Pages\IssueReturnBook;
use Classivo\Library\Filament\Pages\LibraryReports;
use Classivo\Library\Filament\Resources\BookCategories\BookCategoryResource;
use Classivo\Library\Filament\Resources\BookFines\BookFineResource;
use Classivo\Library\Filament\Resources\Books\BookResource;
use Classivo\Library\Filament\Resources\Books\Pages\ListBooks;
use Classivo\Library\Filament\Resources\Ebooks\EbookResource;
use Classivo\Library\Filament\Resources\LibraryMembers\LibraryMemberResource;
use Classivo\Library\Models\BookIssue;
use Classivo\Library\Services\LibraryService;
use Classivo\Library\Support\LibraryPermissions as P;
use Classivo\Library\Tests\TestCase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionsTest extends TestCase
{
    public function test_everything_is_denied_without_permissions(): void
    {
        $this->foundation();
        $this->userWith([]);

        foreach ([BookResource::class, BookCategoryResource::class, BookFineResource::class, EbookResource::class, LibraryMemberResource::class] as $resource) {
            $this->assertFalse($resource::canViewAny(), $resource.' canViewAny');
            $this->assertFalse($resource::canCreate(), $resource.' canCreate');
            $this->assertFalse($resource::canDeleteAny(), $resource.' canDeleteAny');
            $this->assertFalse($resource::canAccess(), $resource.' canAccess');
        }

        $this->assertFalse(IssueReturnBook::canAccess());
        $this->assertFalse(LibraryReports::canAccess());

        Livewire::test(ListBooks::class)->assertForbidden();
    }

    public function test_guest_is_denied(): void
    {
        $this->assertFalse(BookResource::canViewAny());
        $this->assertFalse(IssueReturnBook::canAccess());
    }

    public function test_view_permission_does_not_grant_write_abilities(): void
    {
        $this->foundation();
        $this->userWith([P::BOOKS_VIEW]);
        $book = $this->makeBook();

        $this->assertTrue(BookResource::canViewAny());
        $this->assertTrue(BookResource::canView($book));
        $this->assertFalse(BookResource::canCreate());
        $this->assertFalse(BookResource::canEdit($book));
        $this->assertFalse(BookResource::canDelete($book));
        $this->assertFalse(BookResource::canRestoreAny());
        $this->assertFalse(BookCategoryResource::canViewAny());
        Livewire::test(ListBooks::class)->assertOk();
    }

    public function test_each_write_permission_maps_to_its_ability(): void
    {
        $this->foundation();
        $this->userWith([P::MEMBERS_CREATE, P::MEMBERS_UPDATE, P::MEMBERS_DELETE]);
        $member = $this->makeMember();

        $this->assertFalse(LibraryMemberResource::canViewAny());
        $this->assertTrue(LibraryMemberResource::canCreate());
        $this->assertTrue(LibraryMemberResource::canEdit($member));
        $this->assertTrue(LibraryMemberResource::canDelete($member));
        $this->assertTrue(LibraryMemberResource::canForceDeleteAny());
    }

    public function test_reports_and_issue_page_need_their_own_permissions(): void
    {
        $this->foundation();
        $this->userWith([P::REPORTS_VIEW]);
        $this->assertTrue(LibraryReports::canAccess());
        $this->assertFalse(IssueReturnBook::canAccess());

        $this->userWith([P::RETURN]);
        $this->assertFalse(LibraryReports::canAccess());
        $this->assertTrue(IssueReturnBook::canAccess());
    }

    public function test_page_actions_are_checked_server_side(): void
    {
        $this->foundation();
        $service = app(LibraryService::class);
        $member = $this->makeMember();
        $issue = $service->issue($this->makeBook(['available_qty' => 1]), $member);

        $this->userWith([P::RETURN]);

        Livewire::test(IssueReturnBook::class)->call('renewBook', $issue->id)->assertForbidden();
        Livewire::test(IssueReturnBook::class)->call('markLost', $issue->id)->assertForbidden();
        Livewire::test(IssueReturnBook::class)->call('issueBook')->assertForbidden();
        $this->assertSame(BookIssue::STATUS_ISSUED, $issue->fresh()->status);

        Livewire::test(IssueReturnBook::class)->call('returnBook', $issue->id)->assertOk();
        $this->assertSame(BookIssue::STATUS_RETURNED, $issue->fresh()->status);
    }

    public function test_permission_seeder_creates_all_names_and_grants_roles(): void
    {
        config(['classivo-library.grant_to_roles' => ['librarian']]);
        Role::create(['name' => 'librarian', 'guard_name' => 'web']);

        $this->seed(LibraryPermissionSeeder::class);
        $this->seed(LibraryPermissionSeeder::class);

        $this->assertSame(count(P::all()), Permission::query()->where('name', 'like', 'library.%')->count());

        $user = $this->userWith([]);
        $user->assignRole('librarian');
        $this->assertTrue($user->fresh()->can(P::ISSUE));
        $this->assertTrue(BookResource::canCreate());
    }

    public function test_permission_names_are_the_documented_set(): void
    {
        $this->assertContains('library.books.view', P::all());
        $this->assertContains('library.mark_lost', P::all());
        $this->assertCount(count(array_unique(P::all())), P::all());
    }
}
