<?php

namespace Classivo\Library\Filament\Resources\Books\Pages;

use Classivo\Library\Filament\Imports\BookImporter;
use Classivo\Library\Filament\Resources\Books\BookResource;
use Classivo\Library\Support\LibraryPermissions;
use Filament\Actions\CreateAction;
use Filament\Actions\ImportAction;
use Filament\Resources\Pages\ListRecords;

class ListBooks extends ListRecords
{
    protected static string $resource = BookResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Import Books (spec §16 [Import CSV]) — Filament native importer.
            ImportAction::make()
                ->authorize(fn (): bool => LibraryPermissions::can(LibraryPermissions::BOOKS_IMPORT))
                ->importer(BookImporter::class)
                ->label(__('classivo-library::library.actions.import_books')),
            CreateAction::make(),
        ];
    }
}
