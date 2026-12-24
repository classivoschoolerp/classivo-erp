<?php

namespace Classivo\Library\Filament\Resources\BookCategories;

use BackedEnum;
use Classivo\Library\Filament\Concerns\LibraryNavigation;
use Classivo\Library\Filament\Resources\BookCategories\Pages\CreateBookCategory;
use Classivo\Library\Filament\Resources\BookCategories\Pages\EditBookCategory;
use Classivo\Library\Filament\Resources\BookCategories\Pages\ListBookCategories;
use Classivo\Library\Filament\Resources\BookCategories\Schemas\BookCategoryForm;
use Classivo\Library\Filament\Resources\BookCategories\Tables\BookCategoriesTable;
use Classivo\Library\Filament\Resources\LibraryResource as Resource;
use Classivo\Library\Models\BookCategory;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * BookCategoryResource (spec §16 "Book Categories") — CRUD master for grouping books
 * and eBooks.
 */
class BookCategoryResource extends Resource
{
    use LibraryNavigation;

    protected static string $navKey = 'categories';

    protected static string $permissionPrefix = 'library.categories';

    protected static ?string $model = BookCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 91;

    public static function form(Schema $schema): Schema
    {
        return BookCategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BookCategoriesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBookCategories::route('/'),
            'create' => CreateBookCategory::route('/create'),
            'edit' => EditBookCategory::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
