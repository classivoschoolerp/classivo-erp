<?php

namespace Classivo\Library\Tests\Feature;

use Classivo\Library\Database\Seeders\LibrarySeeder;
use Classivo\Library\Models\Book;
use Classivo\Library\Models\BookIssue;
use Classivo\Library\Tests\TestCase;
use Classivo\Students\Models\Student;

class LibrarySeederTest extends TestCase
{
    public function test_seeder_is_idempotent_and_issues_one_book(): void
    {
        $this->foundation();
        $student = Student::create(['admission_no' => 'ADM-S1', 'first_name' => 'Sample']);

        $this->seed(LibrarySeeder::class);
        $this->seed(LibrarySeeder::class);

        $this->assertSame(4, Book::count());
        $this->assertSame(1, BookIssue::count());
        $this->assertSame(2, Book::where('book_no', 'ACC-0001')->value('available_qty'));
    }
}
