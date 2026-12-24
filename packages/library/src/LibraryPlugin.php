<?php

namespace Classivo\Library;

use Classivo\Library\Filament\Pages\IssueReturnBook;
use Classivo\Library\Filament\Pages\LibraryReports;
use Classivo\Library\Filament\Resources\BookCategories\BookCategoryResource;
use Classivo\Library\Filament\Resources\BookFines\BookFineResource;
use Classivo\Library\Filament\Resources\Books\BookResource;
use Classivo\Library\Filament\Resources\Ebooks\EbookResource;
use Classivo\Library\Filament\Resources\LibraryMembers\LibraryMemberResource;
use Filament\Contracts\Plugin;
use Filament\Panel;

/**
 * Registers the library resources and pages on a Filament panel:
 *
 *     ->plugin(\Classivo\Library\LibraryPlugin::make())
 */
class LibraryPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'classivo-library';
    }

    public function register(Panel $panel): void
    {
        $panel
            ->resources([
                BookResource::class,
                BookCategoryResource::class,
                BookFineResource::class,
                EbookResource::class,
                LibraryMemberResource::class,
            ])
            ->pages([
                IssueReturnBook::class,
                LibraryReports::class,
            ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
