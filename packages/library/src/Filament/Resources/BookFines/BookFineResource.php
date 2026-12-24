<?php

namespace Classivo\Library\Filament\Resources\BookFines;

use BackedEnum;
use Classivo\Library\Filament\Concerns\LibraryNavigation;
use Classivo\Library\Filament\Resources\BookFines\Pages\CreateBookFine;
use Classivo\Library\Filament\Resources\BookFines\Pages\EditBookFine;
use Classivo\Library\Filament\Resources\BookFines\Pages\ListBookFines;
use Classivo\Library\Filament\Resources\BookFines\Schemas\BookFineForm;
use Classivo\Library\Filament\Resources\BookFines\Tables\BookFinesTable;
use Classivo\Library\Filament\Resources\LibraryResource as Resource;
use Classivo\Library\Models\BookFine;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * BookFineResource (spec §16 Settings) — the library lending & fine rules for a
 * branch (per-day rate, issue duration, book/renewal limits).
 */
class BookFineResource extends Resource
{
    use LibraryNavigation;

    protected static string $navKey = 'fine_rules';

    protected static string $permissionPrefix = 'library.fine_rules';

    protected static ?string $model = BookFine::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 96;

    public static function form(Schema $schema): Schema
    {
        return BookFineForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BookFinesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBookFines::route('/'),
            'create' => CreateBookFine::route('/create'),
            'edit' => EditBookFine::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
