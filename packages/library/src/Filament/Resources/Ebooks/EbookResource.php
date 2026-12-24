<?php

namespace Classivo\Library\Filament\Resources\Ebooks;

use BackedEnum;
use Classivo\Library\Filament\Concerns\LibraryNavigation;
use Classivo\Library\Filament\Resources\Ebooks\Pages\CreateEbook;
use Classivo\Library\Filament\Resources\Ebooks\Pages\EditEbook;
use Classivo\Library\Filament\Resources\Ebooks\Pages\ListEbooks;
use Classivo\Library\Filament\Resources\Ebooks\Schemas\EbookForm;
use Classivo\Library\Filament\Resources\Ebooks\Tables\EbooksTable;
use Classivo\Library\Filament\Resources\LibraryResource as Resource;
use Classivo\Library\Models\Ebook;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * EbookResource (spec §16 "eBooks / Digital Library") — digital titles (file or URL).
 */
class EbookResource extends Resource
{
    use LibraryNavigation;

    protected static string $navKey = 'ebooks';

    protected static string $permissionPrefix = 'library.ebooks';

    protected static ?string $model = Ebook::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static ?int $navigationSort = 94;

    public static function form(Schema $schema): Schema
    {
        return EbookForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EbooksTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEbooks::route('/'),
            'create' => CreateEbook::route('/create'),
            'edit' => EditEbook::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
