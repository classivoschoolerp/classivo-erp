<?php

namespace Classivo\Library\Database\Seeders;

use Classivo\Core\Models\Branch;
use Classivo\Core\Models\School;
use Classivo\Core\Tenancy\CurrentContext;
use Classivo\Library\Models\Book;
use Classivo\Library\Models\BookCategory;
use Classivo\Library\Models\BookFine;
use Classivo\Library\Models\Ebook;
use Classivo\Library\Models\LibraryMember;
use Classivo\Library\Services\LibraryService;
use Classivo\Library\Support\Library;
use Illuminate\Database\Seeder;

/**
 * Idempotent demo data with generic, fictional titles:
 *   - a branch fine rule and 14-day loans,
 *   - 2 book categories and 4 books (one with no copies available, to exercise
 *     the "unavailable" guard) and one eBook,
 *   - when a student record exists: a library card and one issued book.
 *
 * Needs a school and a branch (created by the core package seeder).
 */
class LibrarySeeder extends Seeder
{
    public function run(): void
    {
        $school = School::query()->orderBy('id')->first();

        if (! $school) {
            return;
        }

        $branch = Branch::withoutGlobalScopes()->where('school_id', $school->id)->orderBy('id')->first();

        if (! $branch) {
            return;
        }

        app(CurrentContext::class)
            ->setSchoolId($school->id)
            ->setBranchId($branch->id);

        BookFine::updateOrCreate(
            ['school_id' => $school->id, 'branch_id' => $branch->id, 'name' => 'Default fine rule'],
            [
                'fine_per_day' => 1,
                'issue_duration_days' => 14,
                'grace_days' => 0,
                'max_books' => 3,
                'renewal_limit' => 2,
                'status' => true,
            ],
        );

        $fiction = BookCategory::updateOrCreate(
            ['school_id' => $school->id, 'branch_id' => $branch->id, 'name' => 'Fiction'],
            ['description' => 'Novels and story books', 'status' => true],
        );
        $science = BookCategory::updateOrCreate(
            ['school_id' => $school->id, 'branch_id' => $branch->id, 'name' => 'Science'],
            ['description' => 'Science and reference', 'status' => true],
        );

        $books = [
            ['book_no' => 'ACC-0001', 'title' => 'The Lantern Garden', 'author' => 'A. Sample', 'publisher' => 'Example Press', 'category' => $fiction, 'quantity' => 3, 'rack_no' => 'R-01', 'price' => 250, 'isbn' => '9780000000001'],
            ['book_no' => 'ACC-0002', 'title' => 'Atlas of the Night Sky', 'author' => 'B. Example', 'publisher' => 'Sample House', 'category' => $science, 'quantity' => 2, 'rack_no' => 'R-02', 'price' => 499, 'isbn' => '9780000000002'],
            ['book_no' => 'ACC-0003', 'title' => 'The River Race', 'author' => 'C. Demo', 'publisher' => 'Example Press', 'category' => $fiction, 'quantity' => 4, 'rack_no' => 'R-01', 'price' => 199, 'isbn' => '9780000000003'],
            // Intentionally 0 available to demo the "unavailable" guard.
            ['book_no' => 'ACC-0004', 'title' => 'How Machines Work', 'author' => 'D. Placeholder', 'publisher' => 'Sample House', 'category' => $science, 'quantity' => 1, 'available_qty' => 0, 'rack_no' => 'R-02', 'price' => 599, 'isbn' => '9780000000004'],
        ];

        $bookModels = [];

        foreach ($books as $b) {
            $book = Book::firstOrNew(['school_id' => $school->id, 'book_no' => $b['book_no']]);

            // Stock is set only on first creation so a re-run never undoes issued copies.
            if (! $book->exists) {
                $book->available_qty = $b['available_qty'] ?? $b['quantity'];
            }

            $book->fill([
                'branch_id' => $branch->id,
                'book_category_id' => $b['category']->id,
                'title' => $b['title'],
                'author' => $b['author'],
                'publisher' => $b['publisher'],
                'isbn' => $b['isbn'],
                'rack_no' => $b['rack_no'],
                'quantity' => $b['quantity'],
                'price' => $b['price'],
                'barcode' => $b['book_no'],
                'status' => true,
            ])->save();

            $bookModels[$b['book_no']] = $book;
        }

        Ebook::updateOrCreate(
            ['school_id' => $school->id, 'branch_id' => $branch->id, 'title' => 'Introductory Physics (eBook)'],
            [
                'book_category_id' => $science->id,
                'author' => 'Various',
                'format' => 'url',
                'external_url' => 'https://example.com/ebooks/introductory-physics.pdf',
                'downloadable' => true,
                'status' => true,
            ],
        );

        $studentModel = Library::studentModel();

        if (! class_exists($studentModel)) {
            return;
        }

        $student = $studentModel::query()->where('school_id', $school->id)->orderBy('id')->first();

        if (! $student) {
            return;
        }

        // firstOrNew so the auto card number is assigned only on first creation.
        $member = LibraryMember::firstOrNew([
            'school_id' => $school->id,
            'student_id' => $student->id,
        ]);

        if (! $member->exists) {
            $member->card_no = LibraryMember::nextCardNo($school->id);
        }

        $member->fill([
            'branch_id' => $branch->id,
            'max_books' => 3,
            'join_date' => now()->subMonths(2)->toDateString(),
            'status' => 'active',
        ])->save();

        if ($member->activeIssues()->count() === 0) {
            $book = $bookModels['ACC-0001'];

            if ($book->isAvailable()) {
                app(LibraryService::class)->issue($book, $member, [
                    'issue_date' => now()->subDays(3)->toDateString(),
                    'issued_by' => null,
                ]);
            }
        }
    }
}
