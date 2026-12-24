<?php

namespace Classivo\Library\Tests\Feature;

use Classivo\Library\Filament\Pages\IssueReturnBook;
use Classivo\Library\Filament\Pages\LibraryReports;
use Classivo\Library\Filament\Resources\BookFines\Pages\ListBookFines;
use Classivo\Library\Filament\Resources\Books\Pages\ListBooks;
use Classivo\Library\Filament\Resources\Books\Pages\ViewBook;
use Classivo\Library\Filament\Resources\Ebooks\Pages\ListEbooks;
use Classivo\Library\Filament\Resources\LibraryMembers\Pages\ListLibraryMembers;
use Classivo\Library\Support\LibraryPermissions;
use Classivo\Library\Tests\TestCase;
use Livewire\Livewire;

class LibraryPanelTest extends TestCase
{
    public function test_library_pages_render(): void
    {
        $this->foundation();
        $this->userWith(LibraryPermissions::all());

        $book = $this->makeBook();
        $this->makeMember();

        Livewire::test(ListBooks::class)->assertOk();
        Livewire::test(ViewBook::class, ['record' => $book->getRouteKey()])->assertOk();
        Livewire::test(ListLibraryMembers::class)->assertOk();
        Livewire::test(ListEbooks::class)->assertOk();
        Livewire::test(ListBookFines::class)->assertOk();
        Livewire::test(IssueReturnBook::class)->assertOk();
        Livewire::test(LibraryReports::class)->assertOk();
    }
}
