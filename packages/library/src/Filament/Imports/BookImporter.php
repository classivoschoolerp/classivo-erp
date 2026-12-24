<?php

namespace Classivo\Library\Filament\Imports;

use Classivo\Library\Models\Book;
use Classivo\Library\Models\BookCategory;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;

/**
 * BookImporter (spec §16 "Import CSV") — Filament v4 native importer for the Book
 * list. Gives the sample-file download, column mapping, per-row validation and an
 * imported/skipped/failed summary. Follows the reusable StudentImporter pattern:
 * the category is resolved from its NAME (created on the fly when missing) and
 * `available_qty`/`barcode` default from the Book model's create hook.
 */
class BookImporter extends Importer
{
    protected static ?string $model = Book::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('title')->label(__('classivo-library::library.fields.title'))
                ->requiredMapping()
                ->rules(['required', 'string', 'max:255'])
                ->example('Introduction to Algorithms'),
            ImportColumn::make('book_no')->label(__('classivo-library::library.fields.book_no'))
                ->requiredMapping()
                ->rules(['required', 'string', 'max:255'])
                ->example('ACC-0001'),
            ImportColumn::make('isbn')->label(__('classivo-library::library.fields.isbn'))
                ->rules(['nullable', 'string', 'max:255'])
                ->example('9780262033848'),
            ImportColumn::make('category')->label(__('classivo-library::library.fields.category'))
                ->fillRecordUsing(fn () => null)
                ->example('Computer Science'),
            ImportColumn::make('author')->label(__('classivo-library::library.fields.author'))->rules(['nullable', 'string'])->example('Cormen'),
            ImportColumn::make('publisher')->label(__('classivo-library::library.fields.publisher'))->rules(['nullable', 'string'])->example('MIT Press'),
            ImportColumn::make('edition')->label(__('classivo-library::library.fields.edition'))->rules(['nullable', 'string'])->example('3rd'),
            ImportColumn::make('publish_year')->label(__('classivo-library::library.fields.publish_year'))->rules(['nullable', 'string'])->example('2009'),
            ImportColumn::make('rack_no')->label(__('classivo-library::library.fields.rack_no'))->rules(['nullable', 'string'])->example('R-12'),
            ImportColumn::make('quantity')->label(__('classivo-library::library.fields.quantity'))
                ->numeric()
                ->rules(['nullable', 'integer', 'min:1'])
                ->example('5'),
            ImportColumn::make('price')->label(__('classivo-library::library.fields.price'))
                ->numeric()
                ->rules(['nullable', 'numeric', 'min:0'])
                ->example('450'),
        ];
    }

    public function resolveRecord(): ?Book
    {
        // Upsert on the school-unique accession number so a re-run updates in place.
        return Book::firstOrNew([
            'school_id' => current_school_id(),
            'book_no' => trim((string) ($this->data['book_no'] ?? '')),
        ]);
    }

    public function beforeSave(): void
    {
        $categoryName = trim((string) ($this->data['category'] ?? ''));

        if ($categoryName !== '') {
            $this->record->book_category_id = BookCategory::firstOrCreate(
                ['school_id' => current_school_id(), 'name' => $categoryName],
                ['status' => true],
            )->id;
        }

        // A new book with no explicit available count starts fully available.
        if (! $this->record->exists && $this->record->available_qty === null) {
            $this->record->available_qty = (int) ($this->record->quantity ?: 1);
        }
    }

    public function getJobConnection(): ?string
    {
        return 'sync';
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = __('classivo-library::library.messages.import_done', ['count' => number_format($import->successful_rows)]);

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' '.__('classivo-library::library.messages.import_failed', ['count' => number_format($failedRowsCount)]);
        }

        return $body;
    }
}
