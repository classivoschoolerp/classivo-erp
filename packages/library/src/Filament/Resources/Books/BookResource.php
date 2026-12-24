<?php

namespace Classivo\Library\Filament\Resources\Books;

use BackedEnum;
use Classivo\Library\Filament\Concerns\LibraryNavigation;
use Classivo\Library\Filament\Resources\Books\Pages\CreateBook;
use Classivo\Library\Filament\Resources\Books\Pages\EditBook;
use Classivo\Library\Filament\Resources\Books\Pages\ListBooks;
use Classivo\Library\Filament\Resources\Books\Pages\ViewBook;
use Classivo\Library\Filament\Resources\Books\Schemas\BookForm;
use Classivo\Library\Filament\Resources\Books\Tables\BooksTable;
use Classivo\Library\Filament\Resources\LibraryResource as Resource;
use Classivo\Library\Models\Book;
use Classivo\Library\Models\BookIssue;
use Classivo\Library\Support\Library;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * BookResource (spec §16 "Book List") — the library catalogue: list + add/edit,
 * CSV import (BookImporter), a details view with QR/barcode and issue history, and
 * the inline [Issue] action.
 */
class BookResource extends Resource
{
    use LibraryNavigation;

    protected static string $navKey = 'books';

    protected static string $permissionPrefix = 'library.books';

    protected static ?string $model = Book::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 90;

    public static function form(Schema $schema): Schema
    {
        return BookForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BooksTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columns(['default' => 1, 'lg' => 4])
                ->schema([
                    ImageEntry::make('qr')
                        ->visible(fn (Book $record): bool => $record->qr !== '')
                        ->hiddenLabel()
                        ->state(fn (Book $record): string => $record->qr)
                        ->imageWidth(140)
                        ->imageHeight(140)
                        ->extraImgAttributes(['alt' => __('classivo-library::library.fields.qr')])
                        ->columnSpan(1),
                    Section::make(__('classivo-library::library.sections.details'))
                        ->columns(3)
                        ->columnSpan(['lg' => 3])
                        ->schema([
                            TextEntry::make('title')->label(__('classivo-library::library.fields.title'))->weight('bold')->columnSpanFull(),
                            TextEntry::make('book_no')->label(__('classivo-library::library.fields.book_no')),
                            TextEntry::make('barcode')->label(__('classivo-library::library.fields.barcode'))->placeholder('—'),
                            TextEntry::make('isbn')->label(__('classivo-library::library.fields.isbn'))->placeholder('—'),
                            TextEntry::make('category.name')->label(__('classivo-library::library.fields.category_name'))->badge()->color('gray')->placeholder('—'),
                            TextEntry::make('author')->label(__('classivo-library::library.fields.author'))->placeholder('—'),
                            TextEntry::make('publisher')->label(__('classivo-library::library.fields.publisher'))->placeholder('—'),
                            TextEntry::make('edition')->label(__('classivo-library::library.fields.edition'))->placeholder('—'),
                            TextEntry::make('publish_year')->label(__('classivo-library::library.fields.publish_year'))->placeholder('—'),
                            TextEntry::make('rack_no')->label(__('classivo-library::library.fields.rack_no'))->placeholder('—'),
                            TextEntry::make('quantity')->label(__('classivo-library::library.fields.quantity')),
                            TextEntry::make('available_qty')->label(__('classivo-library::library.fields.available_qty'))->badge()
                                ->color(fn (Book $record): string => $record->available_qty > 0 ? 'success' : 'danger'),
                            TextEntry::make('price')->label(__('classivo-library::library.fields.price'))->money(Library::currency())->placeholder('—'),
                        ]),
                ]),
            Section::make(__('classivo-library::library.sections.issue_history'))
                ->collapsible()
                ->schema([
                    RepeatableEntry::make('issues')
                        ->hiddenLabel()
                        ->columns(5)
                        ->schema([
                            TextEntry::make('member.member_name')->label(__('classivo-library::library.fields.member_member_name'))->weight('medium')->placeholder('—'),
                            TextEntry::make('issue_date')->label(__('classivo-library::library.fields.issue_date'))->date()->placeholder('—'),
                            TextEntry::make('due_date')->label(__('classivo-library::library.fields.due_date'))->date()->placeholder('—'),
                            TextEntry::make('return_date')->label(__('classivo-library::library.fields.return_date'))->date()->placeholder(__('classivo-library::library.placeholders.not_returned')),
                            TextEntry::make('status')->label(__('classivo-library::library.fields.status'))->badge()
                                ->formatStateUsing(fn (?string $state): string => BookIssue::statusLabels()[$state] ?? ucfirst((string) $state))
                                ->color(fn (?string $state): string => BookIssue::STATUS_COLORS[$state] ?? 'gray'),
                        ])
                        ->placeholder(__('classivo-library::library.placeholders.never_issued')),
                ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBooks::route('/'),
            'create' => CreateBook::route('/create'),
            'view' => ViewBook::route('/{record}'),
            'edit' => EditBook::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
